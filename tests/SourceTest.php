<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Prüfungen des Quelltextes, die weder die Stubs noch Symcon selbst abfangen.
 */
class SourceTest extends TestCase
{
    private const Prefix = 'GH';

    private const Module = 'GitHubStatus';

    /**
     * Symcon legt für jede öffentliche Methode die globale Funktion GH_<Methode> an.
     * Kollidiert sie mit einer PHP-Funktion, startet kein PHP mehr („failed to fill whole buffer“).
     */
    public function testInstanceFunctionsDoNotCollideWithPHP(): void
    {
        $Internal = get_defined_functions()['internal'];
        require_once $this->moduleFolder() . '/module.php';
        foreach ((new ReflectionClass(self::Module))->getMethods(ReflectionMethod::IS_PUBLIC) as $Method) {
            $this->assertNotContains(strtolower(self::Prefix . '_' . $Method->getName()), $Internal, $Method->getName());
        }
    }

    /**
     * Die Stubs melden immer KR_READY. Der Schutz vor einem Abruf während des Kernelstarts wird deshalb im Quelltext geprüft.
     */
    public function testNoRequestBeforeKernelReady(): void
    {
        $Source = file_get_contents($this->moduleFolder() . '/module.php');
        $this->assertStringContainsString('RegisterMessage(0, IPS_KERNELSTARTED)', $Source);
        $Guard = strpos($Source, 'IPS_GetKernelRunlevel() != KR_READY');
        $this->assertNotFalse($Guard);
        $ApplyChanges = strpos($Source, 'function ApplyChanges');
        $MessageSink = strpos($Source, 'function MessageSink');
        $this->assertGreaterThan($ApplyChanges, $Guard);
        $this->assertLessThan($MessageSink, $Guard);
        // Der einzige Update-Aufruf in ApplyChanges steht hinter dem Schutz
        $this->assertGreaterThan($Guard, strpos($Source, '$this->Update()', $ApplyChanges));
    }

    /**
     * Fehler werden per echo gemeldet, trigger_error hängt eine zweite Meldung an.
     */
    public function testNoTriggerError(): void
    {
        foreach ($this->sourceFiles() as $File) {
            $this->assertStringNotContainsString('trigger_error', file_get_contents($File), basename($File));
        }
    }

    /**
     * Der Modulname wird nur übersetzt, wenn er als Schlüssel in der locale.json steht; aliases bleibt leer.
     */
    public function testModuleNameIsTranslated(): void
    {
        $Module = json_decode(file_get_contents($this->moduleFolder() . '/module.json'), true);
        $this->assertArrayHasKey($Module['name'], $this->locale());
        $this->assertSame([], $Module['aliases']);
    }

    /**
     * Jeder Text in $this->Translate('…'), jeder Text der Zustände und die Texte der Eigenschaften im Formular
     * müssen in der locale.json stehen.
     */
    public function testAllTextsAreTranslated(): void
    {
        $Locale = $this->locale();
        $Source = file_get_contents($this->moduleFolder() . '/module.php');
        preg_match_all("/Translate\\('((?:[^'\\\\]|\\\\.)*)'\\)/", $Source, $Translated);
        $this->assertNotEmpty($Translated[1]);
        // Texte der Zustände: ['Text', 0xFarbe]
        preg_match_all("/=> \\['([^']+)', 0x/", $Source, $States);
        $this->assertCount(12, $States[1]);
        $Form = json_decode(file_get_contents($this->moduleFolder() . '/form.json'), true);
        $this->assertIsArray($Form);
        $Texts = array_merge($Translated[1], $States[1]);
        foreach ($Form['elements'] as $Element) {
            $Texts[] = $Element['caption'];
            if (isset($Element['suffix'])) {
                $Texts[] = $Element['suffix'];
            }
        }
        foreach (array_unique($Texts) as $Text) {
            $this->assertArrayHasKey($Text, $Locale);
        }
    }

    private function moduleFolder(): string
    {
        return __DIR__ . '/../' . self::Module;
    }

    /**
     * @return string[]
     */
    private function sourceFiles(): array
    {
        return array_merge(glob(__DIR__ . '/../libs/*.php'), [$this->moduleFolder() . '/module.php']);
    }

    /**
     * @return array<string, string>
     */
    private function locale(): array
    {
        $Locale = json_decode(file_get_contents($this->moduleFolder() . '/locale.json'), true);
        $this->assertIsArray($Locale);
        return $Locale['translations']['de'];
    }
}
