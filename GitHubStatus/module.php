<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace GitHubStatus {?>' . file_get_contents(__DIR__ . '/../libs/helper/DebugHelper.php') . '}');
eval('declare(strict_types=1);namespace GitHubStatus {?>' . file_get_contents(__DIR__ . '/../libs/helper/VariableProfileHelper.php') . '}');
require_once dirname(__DIR__) . '/libs/GitHubStatusConstants.php';

use GitHubStatus\API;
use GitHubStatus\Property;
use GitHubStatus\State;
use GitHubStatus\Timer;
use GitHubStatus\Variable;

/**
 * @addtogroup GitHubStatus
 * @{
 *
 * @file          module.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2025 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.20
 */

/**
 * GitHubStatus ist die Klasse für das Symcon-Modul 'GitHub-Status'.
 * Erweitert IPSModuleStrict.
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 * @method void UnregisterProfile(string $Name)
 */
class GitHubStatus extends IPSModuleStrict
{
    use \GitHubStatus\VariableProfileHelper;
    use \GitHubStatus\DebugHelper;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(Property::Interval, 5);
        $this->RegisterTimer(Timer::Update, 0, 'GH_Update($_IPS[\'TARGET\']);');
    }

    /**
     * Interne Funktion des SDK.
     */
    public function Destroy(): void
    {
        if (!IPS_InstanceExists($this->InstanceID)) {
            $this->UnregisterProfile('Status.GitHub');
        }
        parent::Destroy();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->RegisterMessage(0, IPS_KERNELSTARTED);

        // Profile aus Versionen vor den Darstellungen entfernen.
        $this->UnregisterProfile('Status.GitHub');
        $this->UnregisterProfile('Components.GitHub');

        $this->RegisterVariableInteger(Variable::Status, $this->Translate('indicator'), $this->IndicatorPresentation(), 1);
        $this->RegisterVariableInteger(Variable::TimeStamp, $this->Translate('updated'), $this->DateTimePresentation(), 2);
        $this->RegisterVariableString(Variable::LastMessage, $this->Translate('description'), [], 3);
        // Die Komponenten belegen die Positionen ab 4, neuere Variablen stehen deshalb dahinter.
        $this->RegisterVariableInteger(
            Variable::IncidentCount,
            $this->Translate('incidents'),
            ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'DIGITS' => 0],
            100
        );
        $this->RegisterVariableString(
            Variable::Incident,
            $this->Translate('current incident'),
            ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'MULTILINE' => true],
            101
        );
        $this->RegisterVariableInteger(Variable::LastQuery, $this->Translate('last query'), $this->DateTimePresentation(), 102);

        $this->SetTimerInterval(Timer::Update, max(1, $this->ReadPropertyInteger(Property::Interval)) * 60 * 1000);

        // Während des Kernelstarts noch nicht abrufen, das folgt mit IPS_KERNELSTARTED.
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        $this->Update();
    }

    /**
     * Interne Funktion des SDK.
     *
     * @param int   $TimeStamp Zeitpunkt der Nachricht.
     * @param int   $SenderID  Absender der Nachricht.
     * @param int   $Message   Nachrichten-ID.
     * @param array $Data      Daten der Nachricht.
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message == IPS_KERNELSTARTED) {
            $this->Update();
        }
    }

    /**
     * Symcon-Instanz-Funktion 'GH_Update'.
     * Liest den aktuellen Status von GitHub und schreibt ihn in die Statusvariablen.
     *
     * @return bool true bei Erfolg, false wenn die Statusseite nicht erreichbar war oder ungültig geantwortet hat.
     */
    public function Update(): bool
    {
        $NewStatus = $this->GetNewStatus();
        $this->SetValue(Variable::LastQuery, time());
        if ($NewStatus === false) {
            $this->SetValue(Variable::LastMessage, $this->Translate('Statuspage unreachable'));
            $this->SetValue(Variable::Status, State::Unreachable);
            // Ohne Abruf ist auch der Zustand der Komponenten unbekannt.
            // Zeitpunkt der letzten Änderung und Störungen behalten den zuletzt gelesenen Stand.
            foreach ($this->GetComponentIdents() as $Ident) {
                $this->SetValue($Ident, State::Unreachable);
            }
            echo $this->Translate('Cannot load GitHub status.') . PHP_EOL;
            return false;
        }
        $this->SetValue(Variable::LastMessage, (string) $NewStatus['status']['description']);
        $this->SetValue(Variable::TimeStamp, (int) strtotime((string) $NewStatus['page']['updated_at']));

        $Indicator = (string) $NewStatus['status']['indicator'];
        if (array_key_exists($Indicator, State::Indicator)) {
            $this->SetValue(Variable::Status, State::Indicator[$Indicator]);
        } else {
            $this->SendDebug('Unknown indicator', $Indicator, 0);
        }

        $this->SetValue(Variable::IncidentCount, count($NewStatus['incidents']));
        // Annahme: Die Statusseite liefert die neueste Störung zuerst (so in incidents.json, 2026-12-05).
        $this->SetValue(Variable::Incident, $this->FormatIncident($NewStatus['incidents'][0] ?? []));

        $Presentation = $this->ComponentPresentation();
        foreach ($NewStatus['components'] as $Component) {
            if (!isset($Component['id'], $Component['name'], $Component['position'], $Component['status'])) {
                continue;
            }
            $Ident = (string) $Component['id'];
            if ($Ident == API::PlaceholderComponent) {
                continue;
            }
            $this->SendDebug('Result', $Component, 0);
            $this->RegisterVariableInteger($Ident, $this->Translate((string) $Component['name']), $Presentation, (int) $Component['position'] + 3);

            $Status = (string) $Component['status'];
            if (array_key_exists($Status, State::Component)) {
                $this->SetValue($Ident, State::Component[$Status]);
            } else {
                $this->SendDebug('Unknown status', $Component, 0);
            }
        }
        return true;
    }

    /**
     * Liefert Titel, Stand und Link einer Störung als mehrzeiligen Text.
     *
     * @param array $Incident Eine Störung aus der Antwort der Statusseite, leer wenn es keine gibt.
     *
     * @return string Eine Zeile je Angabe, leer ohne Störung.
     */
    private function FormatIncident(array $Incident): string
    {
        $Lines = [];
        if (is_string($Incident['name'] ?? null)) {
            $Lines[] = $Incident['name'];
        }
        if (is_string($Incident['status'] ?? null)) {
            $Lines[] = $this->Translate($Incident['status']);
        }
        if (is_string($Incident['shortlink'] ?? null)) {
            $Lines[] = $Incident['shortlink'];
        }
        return implode("\n", $Lines);
    }

    /**
     * Liefert die Idents der Statusvariablen aller bisher angelegten Komponenten.
     *
     * @return string[] Idents der Komponenten-Variablen.
     */
    private function GetComponentIdents(): array
    {
        $Idents = [];
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $ObjectID) {
            $Object = IPS_GetObject($ObjectID);
            if (($Object['ObjectType'] != OBJECTTYPE_VARIABLE) || ($Object['ObjectIdent'] == '')) {
                continue;
            }
            if (in_array($Object['ObjectIdent'], Variable::Fixed)) {
                continue;
            }
            $Idents[] = $Object['ObjectIdent'];
        }
        return $Idents;
    }

    /**
     * Liest den aktuellen Status von GitHub und liefert das Ergebnis.
     *
     * @return false|array Die Antwort der Statusseite, false wenn sie nicht erreichbar ist oder die Antwort ungültig war.
     */
    private function GetNewStatus(): false|array
    {
        $this->SendDebug('Fetch', API::SummaryURL, 0);
        $JsonString = @Sys_GetURLContentEx(API::SummaryURL, ['Timeout'=> API::Timeout]);
        $this->SendDebug('Result', $JsonString, 0);
        if (!$JsonString) {
            return false;
        }
        $Data = json_decode($JsonString, true);
        if (!is_array($Data)
            || !isset($Data['status']['indicator'], $Data['status']['description'], $Data['page']['updated_at'])
            || !is_array($Data['components'] ?? null)
            || (strtotime((string) $Data['page']['updated_at']) === false)
        ) {
            $this->SendDebug('Invalid response', $JsonString, 0);
            return false;
        }
        // Die Liste der Störungen ist für die Auswertung nicht zwingend.
        $Data['incidents'] = array_values(array_filter(is_array($Data['incidents'] ?? null) ? $Data['incidents'] : [], 'is_array'));
        return $Data;
    }

    /**
     * Darstellung der Variable „Status“ (Indikator der Statusseite).
     *
     * @return array Parameter der Darstellung.
     */
    private function IndicatorPresentation(): array
    {
        return $this->StatePresentation([
            State::Unreachable                => ['Statuspage unreachable', 0xFF8000],
            State::Indicator['none']          => ['none', 0x00FF00],
            State::Indicator['minor']         => ['minor', 0xFF8000],
            State::Indicator['major']         => ['major', 0xFF0000],
            State::Indicator['critical']      => ['critical', 0xFF0000],
            State::Indicator['maintenance']   => ['maintenance', 0x3498DB]
        ]);
    }

    /**
     * Darstellung der Variablen der Komponenten.
     *
     * @return array Parameter der Darstellung.
     */
    private function ComponentPresentation(): array
    {
        return $this->StatePresentation([
            State::Unreachable                        => ['Statuspage unreachable', 0xFF8000],
            State::Component['operational']           => ['operational', 0x00FF00],
            State::Component['degraded_performance']  => ['degraded performance', 0xFF8000],
            State::Component['partial_outage']        => ['partial outage', 0xFF0000],
            State::Component['major_outage']          => ['major outage', 0xFF0000],
            State::Component['under_maintenance']     => ['maintenance', 0x3498DB]
        ]);
    }

    /**
     * Baut eine Wertanzeige, die jedem Wert einen Text und eine Farbe zuordnet.
     *
     * @param array $States Je Wert der Variable ein Array aus Text (wird übersetzt) und Farbe.
     *
     * @return array Parameter der Darstellung.
     */
    private function StatePresentation(array $States): array
    {
        $Intervals = [];
        foreach ($States as $Value => [$Caption, $Color]) {
            $Intervals[] = [
                'IntervalMinValue'            => $Value,
                'IntervalMaxValue'            => $Value,
                'ConstantActive'              => true,
                'ConstantValue'               => $this->Translate($Caption),
                'ConversionFactor'            => 0,
                'PrefixActive'                => false,
                'PrefixValue'                 => '',
                'SuffixActive'                => false,
                'SuffixValue'                 => '',
                'DigitsActive'                => false,
                'DigitsValue'                 => 0,
                'IconActive'                  => false,
                'IconValue'                   => '',
                'ColorActive'                 => true,
                'ColorValue'                  => $Color
            ];
        }
        return [
            'PRESENTATION'    => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'ICON'            => 'Information',
            'COLOR'           => -1,
            'PREFIX'          => '',
            'SUFFIX'          => '',
            'USAGE_TYPE'      => 0,
            'PERCENTAGE'      => false,
            'MIN'             => 0,
            'MAX'             => 0,
            'DIGITS'          => 0,
            'INTERVALS_ACTIVE'=> true,
            'INTERVALS'       => json_encode($Intervals)
        ];
    }

    /**
     * Darstellung der Zeitpunkte (Datum und Uhrzeit mit Sekunden).
     *
     * @return array Parameter der Darstellung.
     */
    private function DateTimePresentation(): array
    {
        return [
            'PRESENTATION'   => VARIABLE_PRESENTATION_DATE_TIME,
            'DATE'           => 1,
            'MONTH_TEXT'     => false,
            'DAY_OF_THE_WEEK'=> false,
            'TIME'           => 2
        ];
    }
}

/* @} */
