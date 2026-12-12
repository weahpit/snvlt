<?php
namespace App\Security;
use Symfony\Component\HttpFoundation\Request;
final class HumanChallenge
{
    public function issue(Request $request): string
    {
        $a = random_int(2,9); $b = random_int(1,9);
        $request->getSession()->set('human', ['answer'=>(string)($a+$b), 'time'=>time()]);
        return sprintf('%d + %d', $a, $b);
    }
    public function check(Request $request): bool
    {
        $challenge = $request->getSession()->remove('human');
        $input = trim($request->request->getString('human_answer'));
        return is_array($challenge) && time() - $challenge['time'] <= 600
            && hash_equals($challenge['answer'], $input)
            && $request->request->getString('website') === '';
    }
}
