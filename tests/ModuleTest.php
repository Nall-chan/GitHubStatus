<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Prüft das Verhalten der Instanz, wenn die Statusseite nicht erreichbar ist.
 * Die Stubs liefern für Sys_GetURLContentEx immer einen leeren String.
 */
class ModuleTest extends TestCase
{
    private const ModuleID = '{F790E9C6-B6D5-4FF1-B521-0B65A4CDA907}';

    /** @var array<int, array{0: int, 1: string}> Während des Tests gemeldete PHP-Fehler. */
    private array $Errors = [];

    public function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/stubs/CoreStubs/library.json');
        parent::setUp();
        $this->Errors = [];
        set_error_handler(function (int $Severity, string $Message): bool
        {
            $this->Errors[] = [$Severity, $Message];
            return true;
        });
    }

    public function tearDown(): void
    {
        restore_error_handler();
        parent::tearDown();
    }

    public function testUnreachableStatuspage(): void
    {
        // Schon das Anlegen ruft über ApplyChanges den Status ab und meldet den Fehler.
        ob_start();
        $Iid = IPS_CreateInstance(self::ModuleID);
        ob_end_clean();
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);

        // Variable einer Komponente, wie sie ein früherer erfolgreicher Abruf angelegt hat.
        $ComponentID = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        SetValue($ComponentID, 1);
        IPS_SetParent($ComponentID, $Iid);
        IPS_SetIdent($ComponentID, '8l4ygp009s5s');

        $this->Errors = [];
        $Before = time();
        ob_start();
        $Result = $Intf->Update();
        $Output = ob_get_clean();

        // Genau eine Meldung per echo, keine Folgefehler durch Zugriffe auf die fehlende Antwort.
        $this->assertFalse($Result);
        $this->assertSame($Intf->Translate('Cannot load GitHub status.') . PHP_EOL, $Output);
        $this->assertSame([], $this->Errors, print_r($this->Errors, true));

        $this->assertSame(0, GetValue(IPS_GetObjectIDByIdent('Status', $Iid)));
        $this->assertSame(
            $Intf->Translate('Statuspage unreachable'),
            GetValue(IPS_GetObjectIDByIdent('LastMessage', $Iid))
        );
        $this->assertSame(0, GetValue($ComponentID), 'Komponente muss auf "nicht erreichbar" gehen');
        // Der Abruf wird vermerkt, der Zeitpunkt der letzten Änderung der Statusseite bleibt unberührt.
        $this->assertGreaterThanOrEqual($Before, GetValue(IPS_GetObjectIDByIdent('LastQuery', $Iid)));
        $this->assertSame(0, GetValue(IPS_GetObjectIDByIdent('TimeStamp', $Iid)));
    }

    public function testInterval(): void
    {
        ob_start();
        $Iid = IPS_CreateInstance(self::ModuleID);
        $this->assertSame(5, IPS_GetProperty($Iid, 'Interval'));
        IPS_SetProperty($Iid, 'Interval', 10);
        IPS_ApplyChanges($Iid);
        ob_end_clean();
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        // Die Stubs geben Timer nur über die geschützte Methode des Moduls preis.
        $GetTimerInterval = new ReflectionMethod($Intf, 'GetTimerInterval');
        $this->assertSame(10 * 60 * 1000, $GetTimerInterval->invoke($Intf, 'UpdateGitHubStatus'));
    }
}
