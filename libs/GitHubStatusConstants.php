<?php

declare(strict_types=1);

/**
 * @addtogroup GitHubStatus
 * @{
 *
 * @file          GitHubStatusConstants.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.20
 */

namespace GitHubStatus;

/**
 * Namen der Eigenschaften der Instanz.
 */
class Property
{
    /**
     * Abrufintervall in Minuten.
     */
    public const Interval = 'Interval';
}

/**
 * Namen der Timer der Instanz.
 */
class Timer
{
    public const Update = 'UpdateGitHubStatus';
}

/**
 * Idents der festen Statusvariablen.
 * Die Variablen der Komponenten tragen die ID der Komponente als Ident.
 */
class Variable
{
    public const Status = 'Status';
    public const TimeStamp = 'TimeStamp';
    public const LastMessage = 'LastMessage';
    public const LastQuery = 'LastQuery';
    public const IncidentCount = 'IncidentCount';
    public const Incident = 'Incident';

    /**
     * Alle festen Idents, zur Abgrenzung von den Variablen der Komponenten.
     */
    public const Fixed = [
        self::Status,
        self::TimeStamp,
        self::LastMessage,
        self::LastQuery,
        self::IncidentCount,
        self::Incident
    ];
}

/**
 * Angaben zur Statuspage-API von GitHub.
 */
class API
{
    public const SummaryURL = 'https://www.githubstatus.com/api/v2/summary.json';

    /**
     * Zeitlimit des Abrufs in Millisekunden.
     */
    public const Timeout = 5000;

    /**
     * Komponente ohne eigenen Zustand, GitHub nutzt sie nur als Hinweistext
     * („Visit www.githubstatus.com for more information“).
     */
    public const PlaceholderComponent = '0l2p9nhqnxpd';
}

/**
 * Werte der Statusvariablen.
 */
class State
{
    /**
     * Statusseite nicht erreichbar, gilt für den Indikator und alle Komponenten.
     */
    public const Unreachable = 0;

    /**
     * Wert der Variable „Status“ je Indikator der Statusseite.
     */
    public const Indicator = [
        'none'        => 1,
        'minor'       => 2,
        'major'       => 3,
        'critical'    => 4,
        'maintenance' => 5
    ];

    /**
     * Wert der Variable einer Komponente je Zustand der Komponente.
     */
    public const Component = [
        'operational'          => 1,
        'degraded_performance' => 2,
        'partial_outage'       => 3,
        'major_outage'         => 4,
        'under_maintenance'    => 5
    ];
}

/* @} */
