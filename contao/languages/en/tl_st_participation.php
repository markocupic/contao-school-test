<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/contao-school-test
 */

$GLOBALS['TL_LANG']['tl_st_participation']['student_legend'] = 'Schülerin / Schüler';
$GLOBALS['TL_LANG']['tl_st_participation']['status_legend'] = 'Status';
$GLOBALS['TL_LANG']['tl_st_participation']['result_legend'] = 'Ergebnis';

$GLOBALS['TL_LANG']['tl_st_participation']['studentName'] = ['Name', ''];
$GLOBALS['TL_LANG']['tl_st_participation']['code'] = ['Code', 'Fünfstelliger Code für die Anmeldung.'];
$GLOBALS['TL_LANG']['tl_st_participation']['status'] = ['Status', 'Auf «Offen» zurücksetzen löscht Aufgaben und Antworten: Der Test beginnt neu mit neuen Aufgaben.'];
$GLOBALS['TL_LANG']['tl_st_participation']['statusOptions'] = ['open' => 'Offen', 'running' => 'Läuft', 'locked' => 'Gesperrt', 'finished' => 'Abgegeben'];
$GLOBALS['TL_LANG']['tl_st_participation']['points'] = ['Punkte', ''];
$GLOBALS['TL_LANG']['tl_st_participation']['maxPoints'] = ['Maximale Punkte', ''];
$GLOBALS['TL_LANG']['tl_st_participation']['grade'] = ['Note', ''];
$GLOBALS['TL_LANG']['tl_st_participation']['lang'] = ['Sprache', 'Sprache, die die Schülerin oder der Schüler vor dem Test gewählt hat.'];
$GLOBALS['TL_LANG']['tl_st_participation']['langOptions'] = ['de' => 'Deutsch', 'fr' => 'Französisch', 'it' => 'Italienisch', 'en' => 'Englisch'];
$GLOBALS['TL_LANG']['tl_st_participation']['lockCount'] = ['Anzahl Sperren', 'Wie oft der Test wegen Verlassen gesperrt wurde.'];
$GLOBALS['TL_LANG']['tl_st_participation']['usedSeconds'] = ['Benötigte Zeit (Sekunden)', 'Ohne die Zeit, in der der Test gesperrt war.'];
$GLOBALS['TL_LANG']['tl_st_participation']['startedAt'] = ['Gestartet', ''];
$GLOBALS['TL_LANG']['tl_st_participation']['finishedAt'] = ['Abgegeben', ''];
$GLOBALS['TL_LANG']['tl_st_participation']['reset'] = ['Zurücksetzen', 'Test dieser Schülerin bzw. dieses Schülers zurücksetzen: beginnt mit gleichem Benutzernamen und Code noch einmal von vorne'];
$GLOBALS['TL_LANG']['tl_st_participation']['resetConfirm'] = 'Test zurücksetzen? Antworten, Punkte, Note und Zeit werden gelöscht. Die Schülerin bzw. der Schüler beginnt mit gleichem Benutzernamen und Code noch einmal von vorne.';
$GLOBALS['TL_LANG']['tl_st_participation']['mailSentAt'] = ['Auswertung gesendet', 'Wann der Link zur Auswertung zuletzt per E-Mail gesendet wurde.'];
$GLOBALS['TL_LANG']['tl_st_participation']['mail'] = ['Auswertung senden', 'Persönlichen Link zur Auswertung per E-Mail an die Schülerin bzw. den Schüler senden (nur bei abgegebenem Test und hinterlegter E-Mail-Adresse)'];
$GLOBALS['TL_LANG']['tl_st_participation']['mailConfirm'] = 'Persönlichen Link zur Auswertung per E-Mail an die Schülerin bzw. den Schüler senden? Ein früher gesendeter Link wird damit ungültig.';
$GLOBALS['TL_LANG']['tl_st_participation']['mailSent'] = 'Der Link zur Auswertung von %s wurde an %s gesendet.';
$GLOBALS['TL_LANG']['tl_st_participation']['mailFailed'] = 'Die Auswertung von %s konnte nicht gesendet werden: %s';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAll'] = ['Auswertung an alle senden', 'Persönlichen Link zur Auswertung an alle Schülerinnen und Schüler senden (im Hintergrund, einzeln)'];
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllHelp'] = 'Jedes Kind mit abgegebenem Test und E-Mail-Adresse bekommt eine eigene Mail mit seinem persönlichen Link. Die Mails gehen im Hintergrund nacheinander raus; den Fortschritt und am Ende das Versandprotokoll siehst du unter «Jobs» oben rechts. Der Versand lässt sich jederzeit wieder starten.';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllMode'] = 'Wem senden?';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllMode_unsent'] = 'Nur an alle ohne Auswertung';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllMode_all'] = 'An alle nochmals (neuer Link, der alte wird ungültig)';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllCount'] = '%d Mails';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllSkipped'] = '%d übersprungen';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllSubmit'] = 'Versand starten';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllConfirm'] = 'Versand jetzt starten?';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllBack'] = 'Zurück';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllRunning'] = 'Für diesen Test läuft bereits ein Versand. Warte, bis er fertig ist (siehe «Jobs» oben rechts).';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllNobody'] = 'Niemand bekommt eine Mail: Es gibt keine abgegebenen Tests mit E-Mail-Adresse, die noch eine Auswertung brauchen.';
$GLOBALS['TL_LANG']['tl_st_participation']['mailAllStarted'] = 'Der Versand von %d Mails wurde gestartet. Fortschritt und Versandprotokoll findest du unter «Jobs» oben rechts.';
