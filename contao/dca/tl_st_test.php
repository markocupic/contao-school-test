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

use Contao\DataContainer;
use Contao\DC_Table;
use Markocupic\ContaoSchoolTest\Grading\GradeCalculator;
use Markocupic\ContaoSchoolTest\TestType\MentalArithmeticTestType;
use Markocupic\ContaoSchoolTest\TestType\TaskCounts;

/*
 * The palette of each test type is added by TestDcaListener (onload) from
 * TestTypeInterface::getPaletteFields().
 */
$GLOBALS['TL_DCA']['tl_st_test'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ctable' => ['tl_st_participation'],
        // A copy gets its own participations with new codes (TestDcaListener::onCopy()): the codes are
        // unique, and answers, points and grades of the original belong to the original
        'doNotCopyRecords' => true,
        'switchToEdit' => true,
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['tstamp DESC'],
            'flag' => DataContainer::SORT_DAY_DESC,
            'panelLayout' => 'filter;search,limit',
        ],
        'label' => [
            'fields' => ['title'],
            'format' => '%s',
            // label_callback in TestDcaListener adds class, status counts and resume code
        ],
        'operations' => [
            'edit' => [
                'href' => 'act=edit',
                'icon' => 'edit.svg',
            ],
            'children' => [
                'href' => 'table=tl_st_participation',
                'icon' => 'children.svg',
            ],
            'codesheet' => [
                'href' => 'key=codesheet',
                'icon' => 'bundles/markocupiccontaoschooltest/icons/codesheet.svg',
                'attributes' => 'target="_blank"',
            ],
            'evaluation' => [
                'href' => 'key=evaluation',
                'icon' => 'bundles/markocupiccontaoschooltest/icons/evaluation.svg',
                'attributes' => 'target="_blank"',
            ],
            // Paper version to write in, with a solution sheet
            'worksheet' => [
                'href' => 'key=worksheet',
                'icon' => 'bundles/markocupiccontaoschooltest/icons/worksheet.svg',
                'attributes' => 'target="_blank"',
            ],
            // Try the test like a student, without a code and without SEB (PreviewController)
            'preview' => [
                'route' => 'markocupic_school_test_preview',
                'icon' => 'bundles/markocupiccontaoschooltest/icons/preview.svg',
                'attributes' => 'target="_blank"',
            ],
            'toggle' => [
                'href' => 'act=toggle&amp;field=published',
                'icon' => 'visible.svg',
            ],
            'copy' => [
                'href' => 'act=copy',
                'icon' => 'copy.svg',
            ],
            'delete' => [
                'href' => 'act=delete',
                'icon' => 'delete.svg',
                'attributes' => 'data-action="contao--scroll-offset#store" onclick="if(!confirm(\''.($GLOBALS['TL_LANG']['MSC']['deleteConfirm'] ?? null).'\'))return false"',
            ],
            'show' => [
                'href' => 'act=show',
                'icon' => 'show.svg',
            ],
        ],
    ],
    'palettes' => [
        '__selector__' => ['type'],
        'default' => '{title_legend},title,subject,type',
    ],
    'fields' => [
        'id' => [
            'sql' => 'int(10) unsigned NOT NULL auto_increment',
        ],
        'tstamp' => [
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        // Owner: only this backend user (and admins) see the test, see Security\TestVoter
        'author' => [
            'inputType' => 'select',
            'exclude' => true,
            'filter' => true,
            'foreignKey' => 'tl_user.name',
            'eval' => ['chosen' => true, 'includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'title' => [
            'inputType' => 'text',
            'exclude' => true,
            'search' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 128, 'tl_class' => 'w50'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'subject' => [
            'inputType' => 'select',
            'exclude' => true,
            'filter' => true,
            'sorting' => true,
            'default' => 'Mathe',
            'options' => ['Mathe', 'Deutsch', 'Französisch', 'Englisch', 'RZG', 'NT', 'WAH', 'LK', 'MINT', 'Medien und Informatik', 'Sport', 'Musik', 'Chor', 'TTG', 'BG'],
            'eval' => ['mandatory' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(64) NOT NULL default 'Mathe'",
        ],
        'type' => [
            'inputType' => 'select',
            'exclude' => true,
            'filter' => true,
            'default' => MentalArithmeticTestType::ALIAS,
            // options from TestDcaListener
            'eval' => ['mandatory' => true, 'submitOnChange' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(64) NOT NULL default '".MentalArithmeticTestType::ALIAS."'",
        ],
        'class' => [
            'inputType' => 'select',
            'exclude' => true,
            'filter' => true,
            'foreignKey' => 'tl_st_class.title',
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        // Kind, number of tasks and difficulty per section (Contao 5.7 row wizard). The kinds depend on the test
        // type (TaskKindsInterface), see TestDcaListener. Read by TestType\TaskCounts::rows().
        'taskCounts' => [
            'inputType' => 'rowWizard',
            'exclude' => true,
            'fields' => [
                'kind' => [
                    'label' => &$GLOBALS['TL_LANG']['tl_st_test']['taskCountsKind'],
                    'inputType' => 'select',
                    'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'cell_style' => 'width:60%'],
                ],
                // 0 = the kind is left out (row stays in the list). Not mandatory: «0» must count as a value
                'count' => [
                    'label' => &$GLOBALS['TL_LANG']['tl_st_test']['taskCountsCount'],
                    'inputType' => 'select',
                ],
                // Removed by TestDcaListener::hideDifficulty() for types without difficulty (angles)
                'difficulty' => [
                    'label' => &$GLOBALS['TL_LANG']['tl_st_test']['taskCountsDifficulty'],
                    'inputType' => 'select',
                    'default' => 'medium',
                    'options' => TaskCounts::DIFFICULTIES,
                    'reference' => &$GLOBALS['TL_LANG']['tl_st_test']['difficultyOptions'],
                    'eval' => ['mandatory' => true],
                ],
            ],
            'eval' => ['mandatory' => true, 'min' => 1, 'actions' => ['copy', 'delete'], 'sortable' => true, 'tl_class' => 'clr'],
            'sql' => 'blob NULL',
        ],
        'powerExponents' => [
            // Zehnerpotenzen: only positive or positive and negative exponents (whole test)
            'inputType' => 'radio',
            'exclude' => true,
            'default' => 'all',
            'options' => ['pos', 'all'],
            'reference' => &$GLOBALS['TL_LANG']['tl_st_test']['powerExponentsOptions'],
            'eval' => ['tl_class' => 'clr'],
            'sql' => "varchar(8) NOT NULL default 'all'",
        ],
        'excelAssist' => [
            // Excel-Formeln: list of functions, arguments and coloured references while typing (whole test)
            'inputType' => 'checkbox',
            'exclude' => true,
            'default' => true,
            'eval' => ['tl_class' => 'clr w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => true],
        ],
        'sameTasks' => [
            'inputType' => 'checkbox',
            'exclude' => true,
            'default' => true,
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => true],
        ],
        'tasks' => [
            // Shared tasks of all students, generated on the first start (see TestSession)
            'eval' => ['doNotCopy' => true],
            'sql' => 'mediumtext NULL',
        ],
        'gradeStep' => [
            'inputType' => 'select',
            'exclude' => true,
            'default' => '0.5',
            'options' => GradeCalculator::STEPS,
            'reference' => &$GLOBALS['TL_LANG']['tl_st_test']['gradeStepOptions'],
            'eval' => ['mandatory' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(8) NOT NULL default '0.5'",
        ],
        'pointsForSix' => [
            'inputType' => 'text',
            'exclude' => true,
            'default' => 0,
            'eval' => ['rgxp' => 'natural', 'maxlength' => 5, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        'timeLimit' => [
            'inputType' => 'text',
            'exclude' => true,
            'default' => 0,
            'eval' => ['rgxp' => 'natural', 'maxlength' => 4, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        'lockOnLeave' => [
            'inputType' => 'checkbox',
            'exclude' => true,
            'default' => true,
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => true],
        ],
        'acceptSebBrowserOnly' => [
            'inputType' => 'checkbox',
            'exclude' => true,
            // New tests: only with the Safe Exam Browser; existing tests stay as they are
            'default' => true,
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'sebConfigKey' => [
            'inputType' => 'text',
            'exclude' => true,
            'eval' => ['maxlength' => 64, 'decodeEntities' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(64) NOT NULL default ''",
        ],
        'resumeCode' => [
            'inputType' => 'text',
            'exclude' => true,
            // Exactly 6 characters, generated by TestDcaListener if empty
            'eval' => ['minlength' => 6, 'maxlength' => 6, 'doNotCopy' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(6) NOT NULL default ''",
        ],
        'codeSheetNote' => [
            'inputType' => 'text',
            'exclude' => true,
            'eval' => ['maxlength' => 255, 'tl_class' => 'clr long'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'published' => [
            'inputType' => 'checkbox',
            'exclude' => true,
            'filter' => true,
            'toggle' => true,
            'eval' => ['doNotCopy' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        // Time of publishing, set by TestDcaListener; Cron\UnpublishTestsCron withdraws the test 120 minutes later
        'publishedAt' => [
            'eval' => ['doNotCopy' => true],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        // UUID of the Contao job of a running «Auswertung an alle senden» (Mail\BulkEvaluationMail), empty otherwise
        'evaluationMailJob' => [
            'eval' => ['doNotCopy' => true],
            'sql' => "varchar(36) NOT NULL default ''",
        ],
    ],
];
