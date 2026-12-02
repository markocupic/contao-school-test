<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Task\Power;

/**
 * French, Italian and English texts of the powers of ten (TaskTranslator).
 */
final class PowerTexts
{
    public const TITLES = [
        'Zehnerpotenzen und Zahlen' => ['Puissances de dix et nombres', 'Potenze di dieci e numeri', 'Powers of ten and numbers'],
        'Zerlegen in Zehnerpotenzen' => ['Décomposer en puissances de dix', 'Scomporre in potenze di dieci', 'Splitting into powers of ten'],
        'Wissenschaftliche Schreibweise' => ['Notation scientifique', 'Notazione scientifica', 'Scientific notation'],
        'Rechnen mit Zehnerpotenzen' => ['Calculer avec des puissances de dix', 'Calcolare con le potenze di dieci', 'Calculating with powers of ten'],
        'Rechnen in wissenschaftlicher Schreibweise' => ['Calculer en notation scientifique', 'Calcolare in notazione scientifica', 'Calculating in scientific notation'],
        'Zahlen vergleichen' => ['Comparer des nombres', 'Confrontare numeri', 'Comparing numbers'],
        'Zahlen ordnen' => ['Ordonner des nombres', 'Ordinare numeri', 'Ordering numbers'],
        'Alle Bereiche gemischt' => ['Tous les domaines mélangés', 'Tutti i campi misti', 'All areas mixed'],
        'Nur positive Exponenten' => ['Seulement des exposants positifs', 'Solo esponenti positivi', 'Positive exponents only'],
        'Positive und negative Exponenten' => ['Exposants positifs et négatifs', 'Esponenti positivi e negativi', 'Positive and negative exponents'],
        'Exponenten' => ['Exposants', 'Esponenti', 'Exponents'],
        // Instructions
        'Schreibe den Exponenten in das kleine Feld oben rechts. Negative Exponenten schreibst du mit Minus, zum Beispiel -3.' => ['Écris l’exposant dans la petite case en haut à droite. Les exposants négatifs s’écrivent avec un moins, par exemple -3.', 'Scrivi l’esponente nella casella piccola in alto a destra. Gli esponenti negativi si scrivono con il meno, per esempio -3.', 'Write the exponent in the small box at the top right. Write negative exponents with a minus, for example -3.'],
        'Schreibe die Zahl oder die fehlenden Exponenten.' => ['Écris le nombre ou les exposants manquants.', 'Scrivi il numero o gli esponenti mancanti.', 'Write the number or the missing exponents.'],
        'In der wissenschaftlichen Schreibweise steht vor der Zehnerpotenz eine Zahl von 1 bis unter 10, zum Beispiel 2.5 · 10⁶ oder 3 · 10⁻⁴.' => ['En notation scientifique, le nombre devant la puissance de dix est compris entre 1 et 10 (10 exclu), par exemple 2,5 · 10⁶ ou 3 · 10⁻⁴.', 'Nella notazione scientifica il numero davanti alla potenza di dieci è compreso tra 1 e 10 (escluso), per esempio 2,5 · 10⁶ o 3 · 10⁻⁴.', 'In scientific notation the number in front of the power of ten is at least 1 and less than 10, for example 2.5 · 10⁶ or 3 · 10⁻⁴.'],
        'Beim Multiplizieren werden die Exponenten addiert, beim Dividieren subtrahiert, beim Potenzieren multipliziert.' => ['En multipliant, on additionne les exposants&nbsp;; en divisant, on les soustrait&nbsp;; en élevant à une puissance, on les multiplie.', 'Moltiplicando si sommano gli esponenti, dividendo si sottraggono, elevando a potenza si moltiplicano.', 'When multiplying, add the exponents; when dividing, subtract them; when raising to a power, multiply them.'],
        'Rechne die Zahlen vor den Zehnerpotenzen und die Exponenten getrennt. Achte darauf, dass das Ergebnis in wissenschaftlicher Schreibweise steht.' => ['Calcule séparément les nombres devant les puissances et les exposants. Veille à écrire le résultat en notation scientifique.', 'Calcola separatamente i numeri davanti alle potenze e gli esponenti. Fai attenzione che il risultato sia in notazione scientifica.', 'Calculate the numbers in front of the powers and the exponents separately. Make sure the result is in scientific notation.'],
        'Tippe auf das passende Zeichen.' => ['Touche le bon signe.', 'Tocca il segno giusto.', 'Tap the right sign.'],
        'Ziehe die Karten in die richtige Reihenfolge oder verschiebe sie mit den Pfeilen.' => ['Fais glisser les cartes dans le bon ordre ou déplace-les avec les flèches.', 'Trascina le carte nell’ordine giusto o spostale con le frecce.', 'Drag the cards into the right order or move them with the arrows.'],
    ];

    public const PHRASES = [
        'Ergänze.' => ['Complète.', 'Completa.', 'Complete.'],
        'Schreibe das Ergebnis als Zehnerpotenz.' => ['Écris le résultat sous forme de puissance de dix.', 'Scrivi il risultato come potenza di dieci.', 'Write the result as a power of ten.'],
        'Rechne im Kopf. Schreibe das Ergebnis in wissenschaftlicher Schreibweise.' => ['Calcule de tête. Écris le résultat en notation scientifique.', 'Calcola a mente. Scrivi il risultato in notazione scientifica.', 'Calculate in your head. Write the result in scientific notation.'],
        'Setze &lt;, &gt; oder = ein.' => ['Complète avec &lt;, &gt; ou =.', 'Inserisci &lt;, &gt; o =.', 'Fill in &lt;, &gt; or =.'],
        'Ordne die Zahlen von der kleinsten zur grössten.' => ['Range les nombres du plus petit au plus grand.', 'Ordina i numeri dal più piccolo al più grande.', 'Order the numbers from smallest to largest.'],
        'Ordne die Zahlen von der grössten zur kleinsten.' => ['Range les nombres du plus grand au plus petit.', 'Ordina i numeri dal più grande al più piccolo.', 'Order the numbers from largest to smallest.'],
    ];

    /**
     * Number words in the tasks: German => [fr, it, en] (English short scale: Milliarde = billion).
     */
    public const WORDS = [
        '1 Million' => ['1 million', '1 milione', '1 million'],
        '10 Millionen' => ['10 millions', '10 milioni', '10 million'],
        '100 Millionen' => ['100 millions', '100 milioni', '100 million'],
        '1 Milliarde' => ['1 milliard', '1 miliardo', '1 billion'],
        '10 Milliarden' => ['10 milliards', '10 miliardi', '10 billion'],
        '100 Milliarden' => ['100 milliards', '100 miliardi', '100 billion'],
        '1 Billion' => ['1 billion', '1 bilione', '1 trillion'],
    ];
}
