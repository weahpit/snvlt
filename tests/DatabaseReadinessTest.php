<?php
namespace App\Tests;
use App\Service\DatabaseReadiness;
use Doctrine\DBAL\Connection;
use Psr\Log\NullLogger;
use PHPUnit\Framework\TestCase;
final class DatabaseReadinessTest extends TestCase
{
    public function testMissingTableHandledWithoutCount(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchOne')->with('SELECT to_regclass(:table)', ['table'=>'app_user'])->willReturn(null);
        self::assertSame('missing',(new DatabaseReadiness($db,new NullLogger()))->status());
    }
    public function testIntegerSchemaRequiresUpgrade(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchOne')->willReturnOnConsecutiveCalls('app_user','integer');
        self::assertSame('outdated',(new DatabaseReadiness($db,new NullLogger()))->status());
    }
}
