<?php

namespace App\Controller;

use App\Service\DataImportService;
use Doctrine\DBAL\Connection;
use PDO;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/snvlt/import/donnees')]
class ImportDataController extends AbstractController
{
    public function __construct(
        private DataImportService $importService,
        private CsrfTokenManagerInterface $csrfTokenManager
    ) {
    }

    #[Route('', name: 'app_import_donnees', methods: ['GET'])]
    public function index(): Response
    {
        $this->guardAccess();

        return $this->render('administration/import_donnees/index.html.twig', [
            'tables_cibles' => $this->importService->getTargetTables(),
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    #[Route('/csv/analyser', name: 'app_import_csv_analyser', methods: ['POST'])]
    public function analyserCsv(Request $request): JsonResponse
    {
        $this->guardAccess();
        $this->checkCsrf($request);

        $file = $request->files->get('fichier_csv');
        $target = trim((string) $request->request->get('table_cible', ''));
        if (!$file) {
            return $this->json(['ok' => false, 'message' => 'Veuillez choisir un fichier CSV.'], 400);
        }
        if (!$target) {
            return $this->json(['ok' => false, 'message' => 'Veuillez choisir la table cible.'], 400);
        }
        if (!in_array($target, $this->importService->getTargetTables(), true)) {
            return $this->json(['ok' => false, 'message' => 'Table cible invalide.'], 400);
        }

        try {
            $dir = $this->getParameter('kernel.project_dir') . '/var/import';
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new \RuntimeException('Dossier temporaire d\'import indisponible.');
            }
            $name = 'import_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.csv';
            $file->move($dir, $name);
            $path = $dir . '/' . $name;
            $request->getSession()->set('snvlt_import_csv_path', $path);
            $preview = $this->importService->previewCsv($path, $target);

            return $this->json([
                'ok' => true,
                'message' => 'Apercu pret. Verifiez le mappage avant de lancer l\'import.',
                'target' => $target,
                'preview' => $preview,
                'total_rows' => $this->countCsvRows($path),
            ]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    #[Route('/csv/executer', name: 'app_import_csv_executer', methods: ['POST'])]
    public function executerCsv(Request $request): JsonResponse
    {
        $this->guardAccess();
        $this->checkCsrf($request);

        $path = (string) $request->getSession()->get('snvlt_import_csv_path', '');
        $target = trim((string) $request->request->get('table_cible', ''));
        $mode = $this->normalizeMode((string) $request->request->get('mode', 'skip'));

        $baseDir = realpath($this->getParameter('kernel.project_dir') . '/var/import') ?: '';
        $real = $path ? realpath($path) : '';
        if (!$real || !$baseDir || !str_starts_with($real, $baseDir) || !is_file($real)) {
            return $this->json(['ok' => false, 'message' => 'Aucun fichier analyse. Veuillez recommencer.'], 400);
        }
        if (!$target || !in_array($target, $this->importService->getTargetTables(), true)) {
            return $this->json(['ok' => false, 'message' => 'Table cible invalide.'], 400);
        }

        try {
            @set_time_limit(0);
            $result = $this->importService->importCsv($real, $target, $mode);
            $request->getSession()->remove('snvlt_import_csv_path');
            @unlink($real);

            return $this->json([
                'ok' => true,
                'message' => sprintf(
                    'Import termine : %d ligne(s) importee(s), %d ignoree(s).',
                    $result['inserted'],
                    $result['skipped']
                ),
                'result' => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    #[Route('/legacy/tables', name: 'app_import_legacy_tables', methods: ['POST'])]
    public function tablesSource(Request $request): JsonResponse
    {
        $this->guardAccess();
        $this->checkCsrf($request);

        try {
            $pdo = $this->connectLegacy($request);
            return $this->json([
                'ok' => true,
                'tables' => $this->importService->listLegacyTables($pdo),
                'message' => 'Connexion reussie.'
            ]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    #[Route('/legacy/executer', name: 'app_import_legacy_executer', methods: ['POST'])]
    public function executerLegacy(Request $request): JsonResponse
    {
        $this->guardAccess();
        $this->checkCsrf($request);

        $source = trim((string) $request->request->get('table_source', ''));
        $target = trim((string) $request->request->get('table_cible', ''));
        $mode = $this->normalizeMode((string) $request->request->get('mode', 'skip'));

        if (!$source || !$target) {
            return $this->json(['ok' => false, 'message' => 'Choisissez une table source et une table cible.'], 400);
        }
        if (!in_array($target, $this->importService->getTargetTables(), true)) {
            return $this->json(['ok' => false, 'message' => 'Table cible invalide.'], 400);
        }

        try {
            @set_time_limit(0);
            $pdo = $this->connectLegacy($request);
            $result = $this->importService->importLegacyTable($pdo, $source, $target, $mode);

            return $this->json([
                'ok' => true,
                'message' => sprintf(
                    'Import termine : %d ligne(s) importee(s), %d ignoree(s).',
                    $result['inserted'],
                    $result['skipped']
                ),
                'result' => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    private function connectLegacy(Request $request): PDO
    {
        if (!extension_loaded('pdo_pgsql')) {
            throw new \RuntimeException('L\'extension PHP pdo_pgsql est requise sur l\'hebergement.');
        }

        $host = trim((string) $request->request->get('host', ''));
        $port = (int) $request->request->get('port', 5432);
        $database = trim((string) $request->request->get('database', ''));
        $user = trim((string) $request->request->get('user', ''));
        $password = (string) $request->request->get('password', '');
        if ($host === '' || $database === '' || $user === '') {
            throw new \RuntimeException('Hote, base et utilisateur sont obligatoires.');
        }
        if ($port <= 0 || $port > 65535) {
            $port = 5432;
        }
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $host)) {
            throw new \RuntimeException('Hote invalide.');
        }

        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=prefer', $host, $port, $database);
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10,
        ]);
        $pdo->exec('SET statement_timeout = \'120s\'');

        return $pdo;
    }

    private function normalizeMode(string $mode): string
    {
        return $mode === 'update' ? 'update' : 'skip';
    }

    private function countCsvRows(string $path): int
    {
        $count = 0;
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return 0;
        }
        while (fgets($handle) !== false) {
            $count++;
        }
        fclose($handle);
        return max(0, $count - 1);
    }

    private function guardAccess(): void
    {
        $user = $this->getUser();
        $groupeId = ($user && method_exists($user, 'getCodeGroupe') && $user->getCodeGroupe())
            ? $user->getCodeGroupe()->getId()
            : null;
        if (!$this->isGranted('ROLE_ADMIN') && (int) $groupeId !== 1) {
            throw $this->createAccessDeniedException('Acces reserve aux administrateurs.');
        }
    }

    private function generateCsrfToken(): string
    {
        return $this->csrfTokenManager->getToken('snvlt_import_donnees')->getValue();
    }

    private function checkCsrf(Request $request): void
    {
        $token = (string) $request->request->get('_token', $request->headers->get('X-CSRF-Token', ''));
        if (!$this->isCsrfTokenValid('snvlt_import_donnees', $token)) {
            throw $this->createAccessDeniedException('Jeton de securite invalide.');
        }
    }
}
