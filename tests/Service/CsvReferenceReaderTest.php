<?php
namespace App\Tests\Service;
use App\Service\CsvReferenceReader;
use PHPUnit\Framework\TestCase;
final class CsvReferenceReaderTest extends TestCase {
 public function testSemicolonBomAndAccents(): void {$r=(new CsvReferenceReader())->read("\xEF\xBB\xBFname;number\r\nForêt classée;001\r\n",['name','number']);self::assertSame(';',$r['delimiter']);self::assertSame('Forêt classée',$r['rows'][0]['values']['name']);self::assertSame('001',$r['rows'][0]['values']['number']);}
 public function testCommaAndQuotedDelimiter(): void {$r=(new CsvReferenceReader())->read("name,number\n\"Forêt, secteur A\",001\n",['name','number']);self::assertSame('Forêt, secteur A',$r['rows'][0]['values']['name']);}
 public function testTabAndBlankRecords(): void {$r=(new CsvReferenceReader())->read("name\tnumber\n\nForêt\t001\n",['name','number']);self::assertCount(1,$r['rows']);self::assertSame("\t",$r['delimiter']);}
 public function testMultilineQuotedCell(): void {$r=(new CsvReferenceReader())->read("name;number\n\"Secteur A\nSecteur B\";001\n",['name','number']);self::assertSame("Secteur A\nSecteur B",$r['rows'][0]['values']['name']);}
 public function testUnknownHeaderRejected(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read("unknown\nx\n",['name']);}
 public function testDuplicateHeaderRejected(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read("name;name\nx;y\n",['name']);}
 public function testBadColumnCountRejected(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read("name;number\nx;1;extra\n",['name','number']);}
 public function testUtf16Rejected(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read("n\0a\0m\0e\0",['name']);}
 public function testFormulaIsPlainText(): void {$r=(new CsvReferenceReader())->read("name\n=1+1\n",['name']);self::assertSame('=1+1',$r['rows'][0]['values']['name']);}
 public function testEmptyRowsRejected(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read("name\n\n",['name']);}
 public function testRowLimit(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read("name\n".str_repeat("test\n",2001),['name']);}
 public function testWindows1252(): void {$r=(new CsvReferenceReader())->read("name\nFor\xEAt\n",['name']);self::assertSame('Forêt',$r['rows'][0]['values']['name']);}
 public function testBlankDelimitedRecordsIgnored(): void {$r=(new CsvReferenceReader())->read("name;number\n;\nx;001\n",['name','number']);self::assertCount(1,$r['rows']);}
 public function testByteLimit(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read(str_repeat('x',CsvReferenceReader::MAX_BYTES+1),['name']);}
 public function testCellLimit(): void {$this->expectException(\InvalidArgumentException::class);(new CsvReferenceReader())->read("name\n".str_repeat('x',501)."\n",['name']);}
}
