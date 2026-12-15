/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 *
 * Frontend of the online test: code login, test form with autosave,
 * lock when the student leaves the page (tab change, reload, navigation), resume with the teacher's code, submit.
 * Solutions never reach the browser, grading happens on the server.
 */
(function () {
    'use strict';


    /* ---------- Languages: the student chooses before the test, German is the default ---------- */

    const LANGS = {de: 'Deutsch', fr: 'Français', it: 'Italiano', en: 'English'};

    // sessionStorage: survives a reload, belongs to this tab only and is gone when the tab is closed
    // (shared school computers). Full or blocked storage: try without the constructions, else give up.
    const store = {
        get(key) {
            try {
                return JSON.parse(window.sessionStorage.getItem(key) || 'null');
            } catch (e) {
                return null;
            }
        },
        set(key, value) {
            try {
                window.sessionStorage.setItem(key, JSON.stringify(value));
            } catch (e) {
                try {
                    window.sessionStorage.setItem(key, JSON.stringify(Object.assign({}, value, {ggb: {}})));
                } catch (e2) {
                    // Private mode or no space: the page works without
                }
            }
        },
        remove(key) {
            try {
                window.sessionStorage.removeItem(key);
            } catch (e) {
                // Not available
            }
        },
    };
    const I18N = {
        de: {
            main_mint: 'MINT', sub_mint: 'Raumstation der Tabellen', fxTo: 'bis', note_fmtquote: '«{0}» ist Text und gehört in Anführungszeichen: "{0}".', note_fmtnone: 'Im Format fehlt der Platzhalter für die Zahl, zum Beispiel 0.00.', note_fmtformula: 'Ein Zahlenformat ist keine Formel: Es beginnt nicht mit =.', note_fmtsyntax: 'Dieses Zahlenformat lässt sich nicht lesen.', note_fmtchar: 'Das Zeichen «{0}» kenne ich in einem Zahlenformat nicht.', note_fmtsep: 'Das Tausendertrennzeichen steht zwischen den Ziffern, zum Beispiel #\'##0.', note_fmtvalue: 'Mit deinem Format zeigt die Zelle «{0}».', note_fmtother: 'Bei der Zahl {0} zeigt dein Format «{1}».', fmtInsert: '{0} einfügen (hochgestellt)', fmtLabel: 'Zahlenformat für {0}', fmtBad: 'Dieses Format lässt sich nicht lesen', fxSyntax: 'Syntaxfehler!', fxFunctions: 'Funktionen', fxLabel: 'Formel für {0}', note_noeq: 'Eine Formel beginnt mit einem Gleichheitszeichen =.', note_syntax: 'Diese Formel lässt sich nicht lesen.', note_incomplete: 'Die Formel ist unvollständig.', note_paren: 'Die Klammern stimmen nicht: Jede Klammer muss geöffnet und wieder geschlossen werden.', note_unexpected: 'Mit «{0}» stimmt etwas nicht. Fehlt ein Rechenzeichen oder ein Strichpunkt?', note_quote: 'Ein Anführungszeichen " wird nicht geschlossen.', note_char: 'Das Zeichen «{0}» gehört nicht in eine Formel.', note_range: 'Nach dem Doppelpunkt fehlt das Ende des Bereichs, zum Beispiel B2:B9.', note_word: '«{0}» ist weder eine Zahl noch eine Zelle. Text gehört in Anführungszeichen, nach einem Funktionsnamen folgt eine Klammer.', note_fn: 'Die Funktion {0} gibt es nicht.', note_fnmean: 'Die Funktion {0} gibt es nicht. Meinst du {1}?', note_args: 'Der Funktion {0} fehlen Angaben in der Klammer.', note_pairs: '{0} braucht immer Paare aus Bereich und Kriterium.', note_ranges: 'In {0} müssen alle Bereiche gleich gross sein.', note_text: 'Mit dem Text «{0}» kann man nicht rechnen.', note_div0: 'Division durch null.', note_sqrt: 'Aus einer negativen Zahl lässt sich keine Wurzel ziehen.', note_const: 'Das Resultat stimmt nur bei diesen Zahlen. Verwende Zellbezüge statt eingetippter Zahlen.', note_fill: 'In der ersten Zelle stimmt es. Nach dem Ausfüllen nach unten stimmt es in {0} nicht mehr: Welcher Bezug muss fest bleiben ($)?', note_must: 'Das Resultat stimmt. Verlangt ist aber die Funktion {0}.', note_value: 'Deine Formel ergibt {0}.', note_wrong: 'Das ist noch nicht das gesuchte Resultat.',
            chooseMain: 'Was möchtest du üben?', chooseType: 'Thema', main_arithmetik: 'Arithmetik', main_algebra: 'Algebra', main_geometrie: 'Geometrie',
            chooseArea: 'Bereich', chooseLevel: 'Schwierigkeit', easy: 'Leicht', medium: 'Mittel', hard: 'Anspruchsvoller',
            missionTitle: 'Wohin fliegst du heute?', missionStart: 'Mission starten', sub_arithmetik: 'Planet der Zahlen', sub_algebra: 'Mond der Gleichungen', sub_geometrie: 'Formen-Galaxie', stars: '{0} Sterne', starsOne: '1 Stern', starsRound: 'Sterne in dieser Übung', progress: 'Fortschritt', landing: 'Noch {0} Aufgaben bis zur Landung', landingOne: 'Noch 1 Aufgabe bis zur Landung', landed: 'Alles ausgefüllt: bereit zur Landung!', landedDone: 'Gelandet!',
            practiceHead: 'Üben', practiceIntro2: 'Wähle aus, was du üben möchtest, und die Schwierigkeit. Bei jedem Start gibt es neue Aufgaben. Nichts wird gespeichert und es gibt keine Note. Nach dem Auswerten siehst du zu jeder Aufgabe die Lösung und den Lösungsweg.', otherChoice: 'Andere Auswahl',
            language: 'Sprache', startTitle: 'Test starten', enterCode: 'Gib deinen Benutzernamen und deinen fünfstelligen Code vom Codeblatt ein.', code: 'Code', username: 'Benutzername', usernamePh: 'vorname.nachname', enterUsername: 'Gib deinen Benutzernamen ein.', start: 'Starten',
            codeFive: 'Der Code hat fünf Ziffern.', wait: 'Einen Moment …', noConnection: 'Keine Verbindung zum Server. Versuche es nochmals.',
            interrupted: 'Dein Test wurde unterbrochen.', left: 'Du hast den Test verlassen. Er ist jetzt gesperrt.', lockedTitle: 'Test gesperrt',
            lockedText: 'Deine Antworten sind gespeichert. Melde dich bei deiner Lehrperson. Sie gibt den Wiederaufnahme-Code ein.',
            resumeCode: 'Wiederaufnahme-Code', continue: 'Weiter', otherCode: 'Anderen Code eingeben', enterResume: 'Bitte den Wiederaufnahme-Code eingeben.',
            replaceTask: 'Andere Aufgabe', renewAll: 'Alle Aufgaben neu erzeugen', renewConfirm: 'Alle Aufgaben durch neue ersetzen? Deine Eingaben in der Vorschau gehen verloren.', curateOk: 'Gefällt dir eine Aufgabe nicht (zu ähnlich, zu leicht, zu schwer)? «Andere Aufgabe» tauscht sie gegen eine neue derselben Art und Schwierigkeit. Die Klasse erhält genau diese Aufgaben.', curateStarted: 'Jemand hat den Test schon gestartet: Die Aufgaben lassen sich nicht mehr austauschen.', curateIndividual: 'Ohne «Gleiche Aufgaben für alle» erhält jedes Kind eigene Zufallsaufgaben; Austauschen ist deshalb nicht möglich.', previewTitle: 'Vorschau für Lehrpersonen', previewNote: 'Du löst den Test wie eine Schülerin oder ein Schüler. Nichts wird gespeichert; der Safe Exam Browser und die Sperre beim Verlassen sind ausgeschaltet.', previewStart: 'Test starten', previewBanner: 'Vorschau – nichts wird gespeichert', previewEval: 'Auswertung mit Lösungen ansehen', previewAgain: 'Nochmals lösen', gradeIs: 'Note {0}', alreadyDone: 'Diesen Test hast du bereits abgegeben', handedIn: 'Test abgegeben', timeUpAuto: 'Die Zeit ist abgelaufen. Dein Test wurde automatisch abgegeben.',
            score: '<span>{0}</span> von {1} Punkten', gradeFromTeacher: 'Die Note erhältst du von deiner Lehrperson.', points: '{0} Punkte', minutes: '{0} Minuten', pts: '{0} P.',
            saved: 'Gespeichert', saving: 'Wird gespeichert …', retry: 'Keine Verbindung, neuer Versuch …',
            stayHere: 'Bleibe auf dieser Seite. Wechselst du den Tab oder lädst du die Seite neu, wird der Test gesperrt.',
            handIn: 'Test abgeben', confirm: '<strong>Willst du den Test abgeben?</strong> Danach kannst du nichts mehr ändern.',
            oneOpen: 'Eine Aufgabe ist noch nicht beantwortet.', nOpen: '{0} Aufgaben sind noch nicht beantwortet.', yesHandIn: 'Ja, abgeben', keepGoing: 'Weiter rechnen',
            handingIn: 'Test wird abgegeben …', noConnKeep: 'Keine Verbindung zum Server. Deine Antworten sind noch da, versuche es nochmals.',
            timeUpSubmitting: 'Die Zeit ist abgelaufen. Dein Test wird abgegeben …', remaining: 'Noch {0}',
            whole: 'Ganze', numerator: 'Zähler', denominator: 'Nenner', result: 'Ergebnis', share: 'Anteil in %', column: 'Spalte {0}',
            practiceTitle: 'Üben: {0}', practiceIntro: 'Du bekommst Aufgaben wie im Test, bei jedem Start neue. Nichts wird gespeichert und es gibt keine Note. Nach dem Auswerten siehst du zu jeder Aufgabe die Lösung und den Lösungsweg.',
            practiceTime: 'Zeit wie im Test: {0} Minuten.', practiceStart: 'Übung starten', generating: 'Aufgaben werden erzeugt …', practiceError: 'Die Übung kann nicht gestartet werden.',
            check: 'Auswerten', again: 'Neue Übung', timeUp: 'Die Zeit ist abgelaufen.', checkError: 'Die Auswertung hat nicht geklappt.',
            sort_top: 'Oben: {0}', sort_bottom: 'Unten: {0}', sort_asc: 'kleinste Zahl', sort_desc: 'grösste Zahl', sort_up: 'nach oben', sort_down: 'nach unten', sort_card: 'Karte {0}', pairsRight: '{0} von {1} Nachbarpaaren richtig geordnet.', sortUntouched: 'Du hast die Karten noch nicht geordnet.', sortSolution: 'Richtige Reihenfolge:', cmp_pick: 'Zeichen wählen', exponent: 'Exponent', variant: 'Exponenten',
            fieldsRight: '{0} von {1} Feldern richtig.', right: 'Richtig.', solution: 'Lösung', scoreSmall: '{0} / {1} Punkte',
            practiceResult: '<strong>{0} von {1} Punkten ({2} %).</strong> Schau dir die Lösungswege der falschen Aufgaben an und starte dann eine neue Übung.',
            tryBtn: 'Prüfen', checkAll: 'Übung auswerten', tryWrong: 'Noch nicht richtig.', tryAgain: 'Korrigiere und prüfe nochmals.',
            symCenter: 'Symmetriezentrum', symNone: 'Keine Symmetrie', symClear: 'Alles löschen', symAxis: 'Achse', symUndo: 'Rückgängig', symAxesOk: 'Symmetrieachsen richtig.', symAxesBad: 'Symmetrieachsen nicht richtig (Achse fehlt, zu viele oder schief).', symCenterOk: 'Symmetriezentrum richtig.', symCenterBad: 'Symmetriezentrum nicht richtig.', symSolution: 'Die Lösung ist grün eingezeichnet.',
            symHint: 'Achse: Klicke auf zwei Punkte der Symmetrieachse, sie geht dann durch die ganze Karte. Eine gezeichnete Achse kannst du an der Linie verschieben und an einem ihrer zwei Punkte drehen. Z: Klicke auf das Symmetriezentrum. Hat das Bild keine Symmetrie, klicke auf «Keine Symmetrie». Ungefähr genügt.',
            tryHint: 'Mit «Prüfen» bei einer Aufgabe siehst du, ob deine Eingabe stimmt. Die Lösung bleibt verborgen: Du kannst korrigieren und nochmals prüfen. Erst «Übung auswerten» ganz unten zeigt alle Lösungen. Danach lassen sich die Eingaben nicht mehr ändern.',
            err_invalid_code: 'Diesen Code gibt es nicht. Prüfe deine Eingabe.', err_invalid_login: 'Benutzername oder Code stimmt nicht. Prüfe deine Eingabe.', err_invalid_resume_code: 'Der Wiederaufnahme-Code stimmt nicht.',
            err_too_many_attempts: 'Zu viele falsche Versuche. Warte noch {0} Sekunden und versuche es dann nochmals.',
            err_seb_required: 'Dieser Test kann nur mit dem Safe Exam Browser gelöst werden.',
            err_unknown_type: 'Dieser Test kann nicht gestartet werden. Melde dich bei deiner Lehrperson.',
            geoOff: 'Bei schweren Aufgaben ist das Geodreieck nicht erlaubt.',
            geoShow: 'Geodreieck einblenden', geoHide: 'Geodreieck ausblenden', geoLeft: 'Geodreieck nach links drehen', geoRight: 'Geodreieck nach rechts drehen', geoHint: 'Am Geodreieck ziehen verschiebt es, am runden Griff drehst du es.',
            imagePoints: 'Bildpunkte', board: 'Zeichenfläche: Klicke auf einen Gitterpunkt, um den gewählten Bildpunkt zu setzen.', clearPoints: 'Alle Punkte entfernen', pointsRight: '{0} von {1} Bildpunkten richtig.', solutionDashed: 'Die Lösung ist grün gestrichelt eingezeichnet.', wrongDir: 'Du hast in die falsche Richtung gedreht.',
            err_expired: 'Die Übung ist abgelaufen. Starte eine neue Übung.', err_unavailable: 'Diese Übung ist nicht verfügbar.',
            helpHide: 'Hilfslinien ausblenden', helpShow: 'Hilfslinien einblenden', ggbHint: 'Klicke zuerst auf A′, B′ … und dann in der Zeichnung auf die Stelle, am besten auf einen Schnittpunkt. Einen gesetzten Bildpunkt kannst du mit dem Pfeil verschieben. Verbinde zum Schluss die Bildpunkte mit «Strecke» zur Bildfigur. Hilfslinien darfst du löschen oder ausblenden, die gesetzten Punkte bleiben.', edgesOk: 'Die Bildfigur ist richtig verbunden.', edgesBad: 'Die Bildpunkte sind nicht richtig mit Strecken verbunden.', ggbLoading: 'GeoGebra wird geladen …', ggbError: 'GeoGebra konnte nicht geladen werden.', ggbRetry: 'Nochmals versuchen',
            opt_sum: 'Summenterm', opt_product: 'Produktterm', tag_sum: 'als Summe', tag_product: 'als Produkt', note_sum: 'Gleichwertig, aber noch nicht ohne Klammern und zusammengefasst.', note_product: 'Gleichwertig, aber noch nicht als Produkt oder nicht vollständig faktorisiert.',
            vertices: 'Ecken', triHint: 'Die ersten drei Punkte heissen A, B und C. Willst du einem anderen Punkt einen dieser Namen geben, klicke zuerst auf A, B oder C und dann auf den Punkt. Zeichne zum Schluss die drei Seiten als Strecken. Hilfslinien darfst du löschen oder ausblenden, die Ecken bleiben.', measuresRight: '{0} von {1} Massen stimmen:', yours: 'bei dir {0}', sidesOk: 'Die drei Seiten sind als Strecken gezeichnet.', sidesBad: 'Zeichne die drei Seiten als Strecken.', solutionTri: 'Die Lösung ist grün gestrichelt auf deine Seite AB gelegt.',
        },
        fr: {
            main_mint: 'MINT', sub_mint: 'Station des tableaux', fxTo: 'à', note_fmtquote: '«&nbsp;{0}&nbsp;» est du texte et se met entre guillemets&nbsp;: "{0}".', note_fmtnone: 'Il manque dans le format l’emplacement du nombre, par exemple 0.00.', note_fmtformula: 'Un format de nombre n’est pas une formule&nbsp;: il ne commence pas par =.', note_fmtsyntax: 'Ce format de nombre est illisible.', note_fmtchar: 'Le caractère «&nbsp;{0}&nbsp;» n’est pas connu dans un format de nombre.', note_fmtsep: 'Le séparateur de milliers se place entre les chiffres, par exemple #\'##0.', note_fmtvalue: 'Avec ton format, la cellule affiche «&nbsp;{0}&nbsp;».', note_fmtother: 'Pour le nombre {0}, ton format affiche «&nbsp;{1}&nbsp;».', fmtInsert: 'Insérer {0} (exposant)', fmtLabel: 'Format de nombre pour {0}', fmtBad: 'Ce format est illisible', fxSyntax: 'Erreur de syntaxe!', fxFunctions: 'Fonctions', fxLabel: 'Formule pour {0}', note_noeq: 'Une formule commence par le signe égal =.', note_syntax: 'Cette formule est illisible.', note_incomplete: 'La formule est incomplète.', note_paren: 'Les parenthèses ne sont pas correctes : chaque parenthèse doit être ouverte et refermée.', note_unexpected: 'Quelque chose ne va pas avec «{0}». Manque-t-il un signe d’opération ou un point-virgule ?', note_quote: 'Un guillemet " n’est pas refermé.', note_char: 'Le caractère «{0}» n’a pas sa place dans une formule.', note_range: 'Après les deux-points, il manque la fin de la plage, par exemple B2:B9.', note_word: '«{0}» n’est ni un nombre ni une cellule. Le texte s’écrit entre guillemets, un nom de fonction est suivi d’une parenthèse.', note_fn: 'La fonction {0} n’existe pas.', note_fnmean: 'La fonction {0} n’existe pas. Veux-tu dire {1} ?', note_args: 'Il manque des arguments à la fonction {0}.', note_pairs: '{0} a toujours besoin de paires plage et critère.', note_ranges: 'Dans {0}, toutes les plages doivent avoir la même taille.', note_text: 'On ne peut pas calculer avec le texte «{0}».', note_div0: 'Division par zéro.', note_sqrt: 'On ne peut pas extraire la racine d’un nombre négatif.', note_const: 'Le résultat n’est juste qu’avec ces nombres. Utilise des références de cellules au lieu de nombres tapés.', note_fill: 'C’est juste dans la première cellule. Après la recopie vers le bas, ce n’est plus juste en {0} : quelle référence doit rester fixe ($) ?', note_must: 'Le résultat est juste. Mais il faut utiliser la fonction {0}.', note_value: 'Ta formule donne {0}.', note_wrong: 'Ce n’est pas encore le résultat cherché.',
            chooseMain: 'Que veux-tu travailler ?', chooseType: 'Thème', main_arithmetik: 'Arithmétique', main_algebra: 'Algèbre', main_geometrie: 'Géométrie',
            chooseArea: 'Domaine', chooseLevel: 'Difficulté', easy: 'Facile', medium: 'Moyen', hard: 'Exigeant',
            missionTitle: 'Où voles-tu aujourd’hui&nbsp;?', missionStart: 'Lancer la mission', sub_arithmetik: 'Planète des nombres', sub_algebra: 'Lune des équations', sub_geometrie: 'Galaxie des formes', stars: '{0} étoiles', starsOne: '1 étoile', starsRound: 'Étoiles de cet entraînement', progress: 'Progression', landing: 'Encore {0} tâches avant l’atterrissage', landingOne: 'Encore 1 tâche avant l’atterrissage', landed: 'Tout est rempli&nbsp;: prêt pour l’atterrissage&nbsp;!', landedDone: 'Atterri&nbsp;!',
            practiceHead: 'S’entraîner', practiceIntro2: 'Choisis ce que tu veux travailler et la difficulté. À chaque départ, tu reçois de nouvelles tâches. Rien n’est enregistré et il n’y a pas de note. Après la correction, tu vois la solution et la démarche de chaque tâche.', otherChoice: 'Autre choix',
            language: 'Langue', startTitle: 'Commencer le test', enterCode: 'Saisis ton nom d’utilisateur et ton code à cinq chiffres de la feuille de codes.', code: 'Code', username: 'Nom d’utilisateur', usernamePh: 'prenom.nom', enterUsername: 'Saisis ton nom d’utilisateur.', start: 'Commencer',
            codeFive: 'Le code comporte cinq chiffres.', wait: 'Un instant …', noConnection: 'Pas de connexion au serveur. Réessaie.',
            interrupted: 'Ton test a été interrompu.', left: 'Tu as quitté le test. Il est maintenant bloqué.', lockedTitle: 'Test bloqué',
            lockedText: 'Tes réponses sont enregistrées. Adresse-toi à ton enseignant·e, qui saisira le code de reprise.',
            resumeCode: 'Code de reprise', continue: 'Continuer', otherCode: 'Saisir un autre code', enterResume: 'Saisis le code de reprise.',
            replaceTask: 'Autre exercice', renewAll: 'Générer tous les exercices à nouveau', renewConfirm: 'Remplacer tous les exercices ? Tes saisies dans l’aperçu seront perdues.', curateOk: 'Un exercice ne te plaît pas (trop semblable, trop facile, trop difficile) ? «Autre exercice» le remplace par un nouveau du même type et de la même difficulté. La classe reçoit exactement ces exercices.', curateStarted: 'Quelqu’un a déjà commencé le test : les exercices ne peuvent plus être remplacés.', curateIndividual: 'Sans «Mêmes exercices pour tous», chaque élève reçoit ses propres exercices ; les remplacer n’est donc pas possible.', previewTitle: 'Aperçu pour les enseignants', previewNote: 'Tu résous le test comme une élève ou un élève. Rien n’est enregistré&nbsp;; le Safe Exam Browser et le blocage en quittant la page sont désactivés.', previewStart: 'Commencer le test', previewBanner: 'Aperçu – rien n’est enregistré', previewEval: 'Voir l’évaluation avec les solutions', previewAgain: 'Résoudre encore une fois', gradeIs: 'Note {0}', alreadyDone: 'Tu as déjà rendu ce test', handedIn: 'Test rendu', timeUpAuto: 'Le temps est écoulé. Ton test a été rendu automatiquement.',
            score: '<span>{0}</span> points sur {1}', gradeFromTeacher: 'Ton enseignant·e te donnera la note.', points: '{0} points', minutes: '{0} minutes', pts: '{0} pts',
            saved: 'Enregistré', saving: 'Enregistrement …', retry: 'Pas de connexion, nouvel essai …',
            stayHere: 'Reste sur cette page. Si tu changes d’onglet ou recharges la page, le test sera bloqué.',
            handIn: 'Rendre le test', confirm: '<strong>Veux-tu rendre le test&nbsp;?</strong> Ensuite, tu ne pourras plus rien modifier.',
            oneOpen: 'Une tâche est encore sans réponse.', nOpen: '{0} tâches sont encore sans réponse.', yesHandIn: 'Oui, rendre', keepGoing: 'Continuer à calculer',
            handingIn: 'Le test est en train d’être rendu …', noConnKeep: 'Pas de connexion au serveur. Tes réponses sont conservées, réessaie.',
            timeUpSubmitting: 'Le temps est écoulé. Ton test est rendu …', remaining: 'Encore {0}',
            whole: 'Entiers', numerator: 'Numérateur', denominator: 'Dénominateur', result: 'Résultat', share: 'Part en %', column: 'Colonne {0}',
            practiceTitle: 'S’entraîner&nbsp;: {0}', practiceIntro: 'Tu reçois des tâches comme au test, de nouvelles à chaque fois. Rien n’est enregistré et il n’y a pas de note. Après la correction, tu vois la solution et la démarche de chaque tâche.',
            practiceTime: 'Temps comme au test&nbsp;: {0} minutes.', practiceStart: 'Commencer l’entraînement', generating: 'Création des tâches …', practiceError: 'L’entraînement ne peut pas commencer.',
            check: 'Corriger', again: 'Nouvel entraînement', timeUp: 'Le temps est écoulé.', checkError: 'La correction n’a pas fonctionné.',
            sort_top: 'En haut&nbsp;: {0}', sort_bottom: 'En bas&nbsp;: {0}', sort_asc: 'plus petit nombre', sort_desc: 'plus grand nombre', sort_up: 'vers le haut', sort_down: 'vers le bas', sort_card: 'Carte {0}', pairsRight: '{0} paires voisines sur {1} dans le bon ordre.', sortUntouched: 'Tu n’as pas encore ordonné les cartes.', sortSolution: 'Bon ordre&nbsp;:', cmp_pick: 'Choisir le signe', exponent: 'Exposant', variant: 'Exposants',
            fieldsRight: '{0} cases justes sur {1}.', right: 'Juste.', solution: 'Solution', scoreSmall: '{0} / {1} points',
            practiceResult: '<strong>{0} points sur {1} ({2}&nbsp;%).</strong> Regarde la démarche des tâches fausses, puis commence un nouvel entraînement.',
            tryBtn: 'Vérifier', checkAll: 'Corriger l’entraînement', tryWrong: 'Pas encore juste.', tryAgain: 'Corrige et vérifie encore.',
            symCenter: 'Centre de symétrie', symNone: 'Aucune symétrie', symClear: 'Tout effacer', symAxis: 'Axe', symUndo: 'Annuler', symAxesOk: 'Axes de symétrie justes.', symAxesBad: 'Axes de symétrie faux (axe manquant, en trop ou incliné).', symCenterOk: 'Centre de symétrie juste.', symCenterBad: 'Centre de symétrie faux.', symSolution: 'La solution est dessinée en vert.',
            symHint: 'Axe&nbsp;: clique sur deux points de l’axe de symétrie, il traverse alors toute la carte. Tu peux déplacer un axe dessiné en tirant sur la ligne et le tourner en tirant sur l’un de ses deux points. Z&nbsp;: clique sur le centre de symétrie. Si l’image n’a aucune symétrie, clique sur «&nbsp;Aucune symétrie&nbsp;». À peu près suffit.',
            tryHint: 'Avec «&nbsp;Vérifier&nbsp;» à côté d’une tâche, tu vois si ta réponse est juste. La solution reste cachée&nbsp;: tu peux corriger et vérifier encore. Seul «&nbsp;Corriger l’entraînement&nbsp;» tout en bas montre toutes les solutions. Ensuite, les réponses ne peuvent plus être modifiées.',
            err_invalid_code: 'Ce code n’existe pas. Vérifie ta saisie.', err_invalid_login: 'Le nom d’utilisateur ou le code est incorrect. Vérifie ta saisie.', err_invalid_resume_code: 'Le code de reprise est incorrect.',
            err_too_many_attempts: 'Trop d’essais erronés. Attends encore {0} secondes, puis réessaie.',
            err_seb_required: 'Ce test ne peut être fait qu’avec le Safe Exam Browser.',
            err_unknown_type: 'Ce test ne peut pas commencer. Adresse-toi à ton enseignant·e.',
            geoOff: 'L’équerre n’est pas autorisée pour les tâches difficiles.',
            geoShow: 'Afficher l’équerre', geoHide: 'Masquer l’équerre', geoLeft: 'Tourner l’équerre vers la gauche', geoRight: 'Tourner l’équerre vers la droite', geoHint: 'Fais glisser l’équerre pour la déplacer, utilise la poignée ronde pour la tourner.',
            imagePoints: 'Points images', board: 'Surface de dessin&nbsp;: clique sur un point du quadrillage pour placer le point image choisi.', clearPoints: 'Supprimer tous les points', pointsRight: '{0} points images justes sur {1}.', solutionDashed: 'La solution est dessinée en vert pointillé.', wrongDir: 'Tu as tourné dans le mauvais sens.',
            err_expired: 'L’entraînement a expiré. Commence un nouvel entraînement.', err_unavailable: 'Cet entraînement n’est pas disponible.',
            helpHide: 'Masquer les lignes de construction', helpShow: 'Afficher les lignes de construction', ggbHint: 'Clique d’abord sur A′, B′ … puis dans le dessin à l’endroit voulu, de préférence sur un point d’intersection. Tu peux déplacer un point image placé avec la flèche. Pour finir, relie les points images avec «&nbsp;Segment&nbsp;» pour obtenir la figure image. Tu peux effacer ou masquer les lignes de construction, les points placés restent.', edgesOk: 'La figure image est correctement reliée.', edgesBad: 'Les points images ne sont pas correctement reliés par des segments.', ggbLoading: 'Chargement de GeoGebra …', ggbError: 'GeoGebra n’a pas pu être chargé.', ggbRetry: 'Réessayer',
            opt_sum: 'Somme', opt_product: 'Produit', tag_sum: 'sous forme de somme', tag_product: 'sous forme de produit', note_sum: 'Équivalent, mais pas encore sans parenthèses et réduit.', note_product: 'Équivalent, mais pas encore sous forme de produit ou pas complètement factorisé.',
            vertices: 'Sommets', triHint: 'Les trois premiers points s’appellent A, B et C. Pour donner un de ces noms à un autre point, clique d’abord sur A, B ou C, puis sur le point. Pour finir, trace les trois côtés comme segments. Tu peux effacer ou masquer les lignes de construction, les sommets restent.', measuresRight: '{0} mesures sur {1} sont justes&nbsp;:', yours: 'chez toi {0}', sidesOk: 'Les trois côtés sont tracés comme segments.', sidesBad: 'Trace les trois côtés comme segments.', solutionTri: 'La solution est tracée en vert pointillé sur ton côté AB.',
        },
        it: {
            main_mint: 'MINT', sub_mint: 'Stazione delle tabelle', fxTo: 'fino a', note_fmtquote: '«{0}» è testo e va tra virgolette: "{0}".', note_fmtnone: 'Nel formato manca il segnaposto del numero, ad esempio 0.00.', note_fmtformula: 'Un formato numerico non è una formula: non inizia con =.', note_fmtsyntax: 'Questo formato numerico non si riesce a leggere.', note_fmtchar: 'Il carattere «{0}» non è noto in un formato numerico.', note_fmtsep: 'Il separatore delle migliaia sta tra le cifre, ad esempio #\'##0.', note_fmtvalue: 'Con il tuo formato la cella mostra «{0}».', note_fmtother: 'Con il numero {0} il tuo formato mostra «{1}».', fmtInsert: 'Inserisci {0} (apice)', fmtLabel: 'Formato numerico per {0}', fmtBad: 'Questo formato non si riesce a leggere', fxSyntax: 'Errore di sintassi!', fxFunctions: 'Funzioni', fxLabel: 'Formula per {0}', note_noeq: 'Una formula inizia con il segno di uguale =.', note_syntax: 'Questa formula non si riesce a leggere.', note_incomplete: 'La formula è incompleta.', note_paren: 'Le parentesi non tornano: ogni parentesi va aperta e richiusa.', note_unexpected: 'Con «{0}» c’è qualcosa che non va. Manca un segno di operazione o un punto e virgola?', note_quote: 'Una virgoletta " non viene chiusa.', note_char: 'Il carattere «{0}» non fa parte di una formula.', note_range: 'Dopo i due punti manca la fine dell’intervallo, per esempio B2:B9.', note_word: '«{0}» non è né un numero né una cella. Il testo va tra virgolette, dopo il nome di una funzione segue una parentesi.', note_fn: 'La funzione {0} non esiste.', note_fnmean: 'La funzione {0} non esiste. Intendi {1}?', note_args: 'Alla funzione {0} mancano degli argomenti.', note_pairs: '{0} ha sempre bisogno di coppie di intervallo e criterio.', note_ranges: 'In {0} tutti gli intervalli devono avere la stessa grandezza.', note_text: 'Con il testo «{0}» non si può calcolare.', note_div0: 'Divisione per zero.', note_sqrt: 'Non si può estrarre la radice di un numero negativo.', note_const: 'Il risultato è giusto solo con questi numeri. Usa i riferimenti alle celle invece dei numeri scritti.', note_fill: 'Nella prima cella è giusto. Dopo aver copiato verso il basso non è più giusto in {0}: quale riferimento deve restare fisso ($)?', note_must: 'Il risultato è giusto. È richiesta però la funzione {0}.', note_value: 'La tua formula dà {0}.', note_wrong: 'Non è ancora il risultato cercato.',
            chooseMain: 'Cosa vuoi esercitare?', chooseType: 'Tema', main_arithmetik: 'Aritmetica', main_algebra: 'Algebra', main_geometrie: 'Geometria',
            chooseArea: 'Campo', chooseLevel: 'Difficoltà', easy: 'Facile', medium: 'Medio', hard: 'Impegnativo',
            missionTitle: 'Dove voli oggi?', missionStart: 'Avvia la missione', sub_arithmetik: 'Pianeta dei numeri', sub_algebra: 'Luna delle equazioni', sub_geometrie: 'Galassia delle forme', stars: '{0} stelle', starsOne: '1 stella', starsRound: 'Stelle di questo esercizio', progress: 'Avanzamento', landing: 'Ancora {0} esercizi prima dell’atterraggio', landingOne: 'Ancora 1 esercizio prima dell’atterraggio', landed: 'Tutto compilato: pronti all’atterraggio!', landedDone: 'Atterrati!',
            practiceHead: 'Esercitarsi', practiceIntro2: 'Scegli cosa vuoi esercitare e la difficoltà. A ogni avvio ricevi nuovi esercizi. Non viene salvato nulla e non c’è nessun voto. Dopo la correzione vedi la soluzione e il procedimento di ogni esercizio.', otherChoice: 'Altra scelta',
            language: 'Lingua', startTitle: 'Iniziare il test', enterCode: 'Inserisci il tuo nome utente e il tuo codice di cinque cifre del foglio dei codici.', code: 'Codice', username: 'Nome utente', usernamePh: 'nome.cognome', enterUsername: 'Inserisci il tuo nome utente.', start: 'Iniziare',
            codeFive: 'Il codice ha cinque cifre.', wait: 'Un momento …', noConnection: 'Nessuna connessione al server. Riprova.',
            interrupted: 'Il tuo test è stato interrotto.', left: 'Hai lasciato il test. Ora è bloccato.', lockedTitle: 'Test bloccato',
            lockedText: 'Le tue risposte sono salvate. Rivolgiti al tuo docente: inserirà il codice di ripresa.',
            resumeCode: 'Codice di ripresa', continue: 'Continua', otherCode: 'Inserire un altro codice', enterResume: 'Inserisci il codice di ripresa.',
            replaceTask: 'Altro esercizio', renewAll: 'Generare di nuovo tutti gli esercizi', renewConfirm: 'Sostituire tutti gli esercizi? Le tue risposte nell’anteprima andranno perse.', curateOk: 'Un esercizio non ti piace (troppo simile, troppo facile, troppo difficile)? «Altro esercizio» lo sostituisce con uno nuovo dello stesso tipo e della stessa difficoltà. La classe riceve esattamente questi esercizi.', curateStarted: 'Qualcuno ha già iniziato il test: gli esercizi non si possono più sostituire.', curateIndividual: 'Senza «Stessi esercizi per tutti» ogni allievo riceve esercizi propri; sostituirli non è quindi possibile.', previewTitle: 'Anteprima per docenti', previewNote: 'Risolvi il test come un’allieva o un allievo. Non viene salvato nulla; il Safe Exam Browser e il blocco all’uscita sono disattivati.', previewStart: 'Inizia il test', previewBanner: 'Anteprima – non viene salvato nulla', previewEval: 'Vedi la valutazione con le soluzioni', previewAgain: 'Risolvi di nuovo', gradeIs: 'Voto {0}', alreadyDone: 'Hai già consegnato questo test', handedIn: 'Test consegnato', timeUpAuto: 'Il tempo è scaduto. Il tuo test è stato consegnato automaticamente.',
            score: '<span>{0}</span> punti su {1}', gradeFromTeacher: 'Il voto te lo darà il tuo docente.', points: '{0} punti', minutes: '{0} minuti', pts: '{0} pt.',
            saved: 'Salvato', saving: 'Salvataggio …', retry: 'Nessuna connessione, nuovo tentativo …',
            stayHere: 'Resta su questa pagina. Se cambi scheda o ricarichi la pagina, il test viene bloccato.',
            handIn: 'Consegnare il test', confirm: '<strong>Vuoi consegnare il test?</strong> Dopo non potrai più modificare nulla.',
            oneOpen: 'Un esercizio non ha ancora una risposta.', nOpen: '{0} esercizi non hanno ancora una risposta.', yesHandIn: 'Sì, consegnare', keepGoing: 'Continuare a calcolare',
            handingIn: 'Il test viene consegnato …', noConnKeep: 'Nessuna connessione al server. Le tue risposte sono ancora qui, riprova.',
            timeUpSubmitting: 'Il tempo è scaduto. Il tuo test viene consegnato …', remaining: 'Ancora {0}',
            whole: 'Interi', numerator: 'Numeratore', denominator: 'Denominatore', result: 'Risultato', share: 'Percentuale', column: 'Colonna {0}',
            practiceTitle: 'Esercitarsi: {0}', practiceIntro: 'Ricevi esercizi come nel test, nuovi a ogni avvio. Non viene salvato nulla e non c’è nessun voto. Dopo la correzione vedi la soluzione e il procedimento di ogni esercizio.',
            practiceTime: 'Tempo come nel test: {0} minuti.', practiceStart: 'Iniziare l’esercizio', generating: 'Creazione degli esercizi …', practiceError: 'L’esercizio non può essere avviato.',
            check: 'Correggere', again: 'Nuovo esercizio', timeUp: 'Il tempo è scaduto.', checkError: 'La correzione non è riuscita.',
            sort_top: 'In alto: {0}', sort_bottom: 'In basso: {0}', sort_asc: 'numero più piccolo', sort_desc: 'numero più grande', sort_up: 'su', sort_down: 'giù', sort_card: 'Carta {0}', pairsRight: '{0} coppie vicine su {1} nell’ordine giusto.', sortUntouched: 'Non hai ancora ordinato le carte.', sortSolution: 'Ordine giusto:', cmp_pick: 'Scegli il segno', exponent: 'Esponente', variant: 'Esponenti',
            fieldsRight: '{0} caselle giuste su {1}.', right: 'Giusto.', solution: 'Soluzione', scoreSmall: '{0} / {1} punti',
            practiceResult: '<strong>{0} punti su {1} ({2} %).</strong> Guarda il procedimento degli esercizi sbagliati e poi inizia un nuovo esercizio.',
            tryBtn: 'Verifica', checkAll: 'Correggi l’esercizio', tryWrong: 'Non ancora giusto.', tryAgain: 'Correggi e verifica di nuovo.',
            symCenter: 'Centro di simmetria', symNone: 'Nessuna simmetria', symClear: 'Cancella tutto', symAxis: 'Asse', symUndo: 'Annulla', symAxesOk: 'Assi di simmetria giusti.', symAxesBad: 'Assi di simmetria sbagliati (asse mancante, in più o inclinato).', symCenterOk: 'Centro di simmetria giusto.', symCenterBad: 'Centro di simmetria sbagliato.', symSolution: 'La soluzione è disegnata in verde.',
            symHint: 'Asse: clicca su due punti dell’asse di simmetria, che attraversa poi tutta la carta. Puoi spostare un asse disegnato trascinando la linea e ruotarlo trascinando uno dei suoi due punti. Z: clicca sul centro di simmetria. Se l’immagine non ha simmetria, clicca su «Nessuna simmetria». Basta all’incirca.',
            tryHint: 'Con «Verifica» accanto a un esercizio vedi se la tua risposta è giusta. La soluzione resta nascosta: puoi correggere e verificare di nuovo. Solo «Correggi l’esercizio» in fondo mostra tutte le soluzioni. Dopo, le risposte non si possono più modificare.',
            err_invalid_code: 'Questo codice non esiste. Controlla l’inserimento.', err_invalid_login: 'Nome utente o codice errato. Controlla l’inserimento.', err_invalid_resume_code: 'Il codice di ripresa non è corretto.',
            err_too_many_attempts: 'Troppi tentativi errati. Aspetta ancora {0} secondi e poi riprova.',
            err_seb_required: 'Questo test si può svolgere solo con il Safe Exam Browser.',
            err_unknown_type: 'Questo test non può essere avviato. Rivolgiti al tuo docente.',
            geoOff: 'Per i compiti difficili la squadra non è permessa.',
            geoShow: 'Mostra la squadra', geoHide: 'Nascondi la squadra', geoLeft: 'Ruota la squadra a sinistra', geoRight: 'Ruota la squadra a destra', geoHint: 'Trascina la squadra per spostarla, usa la maniglia rotonda per ruotarla.',
            imagePoints: 'Punti immagine', board: 'Area di disegno: clicca su un punto della griglia per posizionare il punto immagine scelto.', clearPoints: 'Eliminare tutti i punti', pointsRight: '{0} punti immagine giusti su {1}.', solutionDashed: 'La soluzione è disegnata in verde tratteggiato.', wrongDir: 'Hai ruotato nella direzione sbagliata.',
            err_expired: 'L’esercizio è scaduto. Inizia un nuovo esercizio.', err_unavailable: 'Questo esercizio non è disponibile.',
            helpHide: 'Nascondi le linee di costruzione', helpShow: 'Mostra le linee di costruzione', ggbHint: 'Clicca prima su A′, B′ … e poi nel disegno nel punto giusto, possibilmente su un punto di intersezione. Puoi spostare un punto immagine già posizionato con la freccia. Alla fine collega i punti immagine con «Segmento» per ottenere la figura immagine. Puoi cancellare o nascondere le linee di costruzione, i punti posizionati restano.', edgesOk: 'La figura immagine è collegata correttamente.', edgesBad: 'I punti immagine non sono collegati correttamente con dei segmenti.', ggbLoading: 'Caricamento di GeoGebra …', ggbError: 'Non è stato possibile caricare GeoGebra.', ggbRetry: 'Riprova',
            opt_sum: 'Somma', opt_product: 'Prodotto', tag_sum: 'come somma', tag_product: 'come prodotto', note_sum: 'Equivalente, ma non ancora senza parentesi e semplificato.', note_product: 'Equivalente, ma non ancora come prodotto o non scomposto completamente.',
            vertices: 'Vertici', triHint: 'I primi tre punti si chiamano A, B e C. Per dare uno di questi nomi a un altro punto, clicca prima su A, B o C e poi sul punto. Alla fine traccia i tre lati come segmenti. Puoi cancellare o nascondere le linee di costruzione, i vertici restano.', measuresRight: '{0} misure su {1} sono giuste:', yours: 'da te {0}', sidesOk: 'I tre lati sono tracciati come segmenti.', sidesBad: 'Traccia i tre lati come segmenti.', solutionTri: 'La soluzione è disegnata in verde tratteggiato sul tuo lato AB.',
        },
        en: {
            main_mint: 'STEM', sub_mint: 'Spreadsheet station', fxTo: 'to', note_fmtquote: '“{0}” is text and goes in quotation marks: "{0}".', note_fmtnone: 'The format has no placeholder for the number, for example 0.00.', note_fmtformula: 'A number format is not a formula: it does not start with =.', note_fmtsyntax: 'This number format cannot be read.', note_fmtchar: 'The character “{0}” is not known in a number format.', note_fmtsep: 'The thousands separator goes between the digits, for example #\'##0.', note_fmtvalue: 'With your format the cell shows “{0}”.', note_fmtother: 'For the number {0} your format shows “{1}”.', fmtInsert: 'Insert {0} (superscript)', fmtLabel: 'Number format for {0}', fmtBad: 'This format cannot be read', fxSyntax: 'Syntax error!', fxFunctions: 'Functions', fxLabel: 'Formula for {0}', note_noeq: 'A formula starts with an equals sign =.', note_syntax: 'This formula cannot be read.', note_incomplete: 'The formula is incomplete.', note_paren: 'The brackets do not match: every bracket must be opened and closed.', note_unexpected: 'Something is wrong with “{0}”. Is an operator or a semicolon missing?', note_quote: 'A quotation mark " is not closed.', note_char: 'The character “{0}” does not belong in a formula.', note_range: 'After the colon the end of the range is missing, for example B2:B9.', note_word: '“{0}” is neither a number nor a cell. Text goes in quotation marks, a function name is followed by a bracket.', note_fn: 'The function {0} does not exist.', note_fnmean: 'The function {0} does not exist. Do you mean {1}?', note_args: 'The function {0} is missing arguments.', note_pairs: '{0} always needs pairs of range and criterion.', note_ranges: 'In {0} all ranges must have the same size.', note_text: 'You cannot calculate with the text “{0}”.', note_div0: 'Division by zero.', note_sqrt: 'You cannot take the root of a negative number.', note_const: 'The result is only right with these numbers. Use cell references instead of typed-in numbers.', note_fill: 'It is right in the first cell. After filling down it is no longer right in {0}: which reference must stay fixed ($)?', note_must: 'The result is right. But the function {0} is required.', note_value: 'Your formula gives {0}.', note_wrong: 'That is not the result we are looking for yet.',
            chooseMain: 'What do you want to practise?', chooseType: 'Topic', main_arithmetik: 'Arithmetic', main_algebra: 'Algebra', main_geometrie: 'Geometry',
            chooseArea: 'Area', chooseLevel: 'Difficulty', easy: 'Easy', medium: 'Medium', hard: 'Challenging',
            missionTitle: 'Where are you flying today?', missionStart: 'Start the mission', sub_arithmetik: 'Planet of numbers', sub_algebra: 'Moon of equations', sub_geometrie: 'Shape galaxy', stars: '{0} stars', starsOne: '1 star', starsRound: 'Stars in this practice', progress: 'Progress', landing: '{0} tasks left until landing', landingOne: '1 task left until landing', landed: 'All filled in: ready to land!', landedDone: 'Landed!',
            practiceHead: 'Practice', practiceIntro2: 'Choose what you want to practise and the difficulty. Every start gives you new tasks. Nothing is saved and there is no grade. After checking you see the solution and the steps for every task.', otherChoice: 'Change selection',
            language: 'Language', startTitle: 'Start the test', enterCode: 'Enter your username and your five-digit code from the code sheet.', code: 'Code', username: 'Username', usernamePh: 'firstname.lastname', enterUsername: 'Enter your username.', start: 'Start',
            codeFive: 'The code has five digits.', wait: 'One moment …', noConnection: 'No connection to the server. Please try again.',
            interrupted: 'Your test was interrupted.', left: 'You left the test. It is now locked.', lockedTitle: 'Test locked',
            lockedText: 'Your answers are saved. Go to your teacher, who will enter the resume code.',
            resumeCode: 'Resume code', continue: 'Continue', otherCode: 'Enter a different code', enterResume: 'Please enter the resume code.',
            replaceTask: 'Other task', renewAll: 'Generate all tasks anew', renewConfirm: 'Replace all tasks? Your entries in the preview will be lost.', curateOk: 'Don’t like a task (too similar, too easy, too hard)? «Other task» replaces it with a new one of the same kind and difficulty. The class gets exactly these tasks.', curateStarted: 'Somebody has already started the test: the tasks can no longer be replaced.', curateIndividual: 'Without «Same tasks for everyone» every student gets their own random tasks, so replacing is not possible.', previewTitle: 'Preview for teachers', previewNote: 'You solve the test like a student. Nothing is saved; the Safe Exam Browser and the lock on leaving are switched off.', previewStart: 'Start test', previewBanner: 'Preview – nothing is saved', previewEval: 'See the evaluation with solutions', previewAgain: 'Solve again', gradeIs: 'Grade {0}', alreadyDone: 'You have already handed in this test', handedIn: 'Test handed in', timeUpAuto: 'Time is up. Your test was handed in automatically.',
            score: '<span>{0}</span> of {1} points', gradeFromTeacher: 'Your teacher will give you the grade.', points: '{0} points', minutes: '{0} minutes', pts: '{0} pts',
            saved: 'Saved', saving: 'Saving …', retry: 'No connection, retrying …',
            stayHere: 'Stay on this page. If you switch tabs or reload the page, the test will be locked.',
            handIn: 'Hand in the test', confirm: '<strong>Do you want to hand in the test?</strong> You cannot change anything afterwards.',
            oneOpen: 'One task has not been answered yet.', nOpen: '{0} tasks have not been answered yet.', yesHandIn: 'Yes, hand in', keepGoing: 'Keep working',
            handingIn: 'Handing in the test …', noConnKeep: 'No connection to the server. Your answers are still here, please try again.',
            timeUpSubmitting: 'Time is up. Your test is being handed in …', remaining: '{0} left',
            whole: 'Whole', numerator: 'Numerator', denominator: 'Denominator', result: 'Result', share: 'Share in %', column: 'Column {0}',
            practiceTitle: 'Practice: {0}', practiceIntro: 'You get tasks like in the test, new ones every time. Nothing is saved and there is no grade. After checking you see the solution and the steps for every task.',
            practiceTime: 'Time as in the test: {0} minutes.', practiceStart: 'Start practice', generating: 'Creating tasks …', practiceError: 'The practice cannot be started.',
            check: 'Check', again: 'New practice', timeUp: 'Time is up.', checkError: 'The check did not work.',
            sort_top: 'Top: {0}', sort_bottom: 'Bottom: {0}', sort_asc: 'smallest number', sort_desc: 'largest number', sort_up: 'move up', sort_down: 'move down', sort_card: 'Card {0}', pairsRight: '{0} of {1} neighbouring pairs in the right order.', sortUntouched: 'You have not ordered the cards yet.', sortSolution: 'Right order:', cmp_pick: 'Choose the sign', exponent: 'Exponent', variant: 'Exponents',
            fieldsRight: '{0} of {1} fields correct.', right: 'Correct.', solution: 'Solution', scoreSmall: '{0} / {1} points',
            practiceResult: '<strong>{0} of {1} points ({2} %).</strong> Look at the steps of the wrong tasks, then start a new practice.',
            tryBtn: 'Check', checkAll: 'Finish and show solutions', tryWrong: 'Not right yet.', tryAgain: 'Correct it and check again.',
            symCenter: 'Centre of symmetry', symNone: 'No symmetry', symClear: 'Delete all', symAxis: 'Axis', symUndo: 'Undo', symAxesOk: 'Axes of symmetry right.', symAxesBad: 'Axes of symmetry wrong (an axis missing, too many or tilted).', symCenterOk: 'Centre of symmetry right.', symCenterBad: 'Centre of symmetry wrong.', symSolution: 'The solution is drawn in green.',
            symHint: 'Axis: click two points of the axis of symmetry; it then crosses the whole card. You can move a drawn axis by dragging the line and turn it by dragging one of its two points. Z: click the centre of symmetry. If the picture has no symmetry, click “No symmetry”. Roughly is enough.',
            tryHint: 'Use «Check» next to a task to see whether your answer is right. The solution stays hidden, so you can correct it and check again. Only «Finish and show solutions» at the bottom shows all solutions. After that, the answers can no longer be changed.',
            err_invalid_code: 'This code does not exist. Check your entry.', err_invalid_login: 'Username or code is wrong. Check your entry.', err_invalid_resume_code: 'The resume code is wrong.',
            err_too_many_attempts: 'Too many wrong attempts. Wait {0} more seconds, then try again.',
            err_seb_required: 'This test can only be taken with the Safe Exam Browser.',
            err_unknown_type: 'This test cannot be started. Ask your teacher.',
            geoOff: 'The set square is not allowed for hard tasks.',
            geoShow: 'Show the set square', geoHide: 'Hide the set square', geoLeft: 'Rotate the set square to the left', geoRight: 'Rotate the set square to the right', geoHint: 'Drag the set square to move it, use the round handle to rotate it.',
            imagePoints: 'Image points', board: 'Drawing area: click a grid point to place the selected image point.', clearPoints: 'Remove all points', pointsRight: '{0} of {1} image points correct.', solutionDashed: 'The solution is drawn as a dashed green line.', wrongDir: 'You rotated in the wrong direction.',
            err_expired: 'The practice has expired. Start a new practice.', err_unavailable: 'This practice is not available.',
            helpHide: 'Hide construction lines', helpShow: 'Show construction lines', ggbHint: 'First click A′, B′ … and then the spot in the drawing, ideally an intersection point. You can move a placed image point with the arrow tool. Finally, join the image points with “Segment” to form the image figure. You may delete or hide construction lines; the placed points stay.', edgesOk: 'The image figure is joined correctly.', edgesBad: 'The image points are not joined correctly with segments.', ggbLoading: 'Loading GeoGebra …', ggbError: 'GeoGebra could not be loaded.', ggbRetry: 'Try again',
            opt_sum: 'Sum', opt_product: 'Product', tag_sum: 'as a sum', tag_product: 'as a product', note_sum: 'Equivalent, but not yet without brackets and simplified.', note_product: 'Equivalent, but not yet a product or not completely factorised.',
            vertices: 'Vertices', triHint: 'The first three points are called A, B and C. To give one of these names to another point, first click A, B or C and then the point. Finally draw the three sides as segments. You may delete or hide construction lines; the vertices stay.', measuresRight: '{0} of {1} measures are right:', yours: 'yours {0}', sidesOk: 'The three sides are drawn as segments.', sidesBad: 'Draw the three sides as segments.', solutionTri: 'The solution is drawn in dashed green on your side AB.',
        },
    };

    // Not remembered on purpose: on a shared computer every student starts in German
    let lang = 'de';

    const tx = (key, ...args) => {
        let s = I18N[lang][key] ?? I18N.de[key] ?? key;
        args.forEach((v, i) => {
            s = s.split('{' + i + '}').join(v);
        });

        return s;
    };

    // Decimal comma in French and Italian
    const fmtNum = (v) => {
        const t = String(+(+v).toFixed(2));

        return 'fr' === lang || 'it' === lang ? t.replace('.', ',') : t;
    };

    // Safe Exam Browser: with the modern WebView (macOS, iOS) SEB sends no header, the server then
    // checks the Config Key hash of this page from the SEB JavaScript API
    const sebInfo = () => {
        const seb = window.SafeExamBrowser;

        if (!seb) {
            return null;
        }

        return {ck: String(seb.security?.configKey || ''), url: location.href.split('#')[0], v: String(seb.version || '')};
    };

    // SEB for macOS and iOS fills the keys only after this call (asynchronously)
    const sebReady = new Promise((resolve) => {
        try {
            const update = window.SafeExamBrowser?.security?.updateKeys;

            if (typeof update !== 'function') {
                resolve();

                return;
            }

            update.call(window.SafeExamBrowser.security, () => resolve());
            setTimeout(resolve, 1500);
        } catch (e) {
            // Not in SEB or an older version
            resolve();
        }
    });

    const errorText = (res, fallbackKey) => (res && res.error && I18N.de['err_' + res.error] ? tx('err_' + res.error, res.wait || 120) : tx(fallbackKey));

    // Icons of the practice screen (stroke SVG, decorative)
    const ICON = {
        star: '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.9 6.6 7.1.6-5.4 4.7 1.6 7L12 17.3 5.8 20.9l1.6-7L2 9.2l7.1-.6z"/></svg>',
        rocket: '<svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24"><path d="M5 12c2.5-3.6 7-5.5 13-5.5 1.8 0 3.5 2.5 3.5 5.5s-1.7 5.5-3.5 5.5C12 17.5 7.5 15.6 5 12z" fill="currentColor"/><path d="M8.5 8.2L6 4.5h3.6l3.2 2.8zM8.5 15.8L6 19.5h3.6l3.2-2.8z" fill="currentColor"/><circle cx="16" cy="12" r="1.9" fill="#1b2147"/><path d="M4.5 12L1 10v4z" fill="#ff8a5b"/></svg>',
        arithmetik: '<svg aria-hidden="true" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
        algebra: '<svg aria-hidden="true" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 7h7M4 17h7M15 6l5 12M20 6l-5 12"/></svg>',
        geometrie: '<svg aria-hidden="true" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"><path d="M12 3l9 17H3z"/></svg>',
        mint: '<svg aria-hidden="true" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"><path d="M3 5h18v14H3zM3 10h18M3 14.5h18M9 5v14"/></svg>',
    };

    // Stars collected in this browser (one per task solved completely in an evaluated practice)
    const stars = {
        get() {
            try {
                return Math.max(0, parseInt(window.localStorage.getItem('st-stars') || '0', 10) || 0);
            } catch (e) {
                return 0;
            }
        },
        add(n) {
            try {
                window.localStorage.setItem('st-stars', String(stars.get() + n));
            } catch (e) {
                // Not available: no stars
            }
        },
    };

    function langPicker() {
        return `<div class="st-lang" role="group" aria-label="${tx('language')}">${Object.entries(LANGS).map(([k, name]) => `<button type="button" class="st-langbtn${k === lang ? ' on' : ''}" data-lang="${k}" lang="${k}" aria-pressed="${k === lang}">${name}</button>`).join('')}</div>`;
    }

    function bindPicker(root, rerender) {
        root.querySelectorAll('[data-lang]').forEach((b) => b.addEventListener('click', () => {
            lang = b.dataset.lang;
            rerender();
        }));
    }

    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    // Shared by exam and practice. t.q is generated by the server (numbers and fraction markup only).
    function taskHtml(t, ti) {
        const a = t.a;
        let input = '';

        if ('num' === a.type) {
            const suffix = a.suffix ? `<span class="st-suffix">${esc(a.suffix)}</span>` : '';
            input = `<span class="st-num">${a.est ? '≈ ' : ''}<input data-k="${t.id}" inputmode="decimal" autocomplete="off" aria-label="${tx('result')}">${suffix}</span>`;
        } else if ('frac' === a.type) {
            const whole = a.noWhole ? '' : `<input class="st-w" data-k="${t.id}" data-part="w" inputmode="numeric" autocomplete="off" aria-label="${tx('whole')}">`;
            input = `<span class="st-frac">${whole}<span class="st-stack"><input data-k="${t.id}" data-part="n" inputmode="numeric" autocomplete="off" aria-label="${tx('numerator')}"><span class="st-bar"></span><input data-k="${t.id}" data-part="d" inputmode="numeric" autocomplete="off" aria-label="${tx('denominator')}"></span></span>`;
        } else if ('rat' === a.type) {
            input = `<span class="st-num st-rat"><i>x</i>&nbsp;= <input data-k="${t.id}" inputmode="text" autocomplete="off" autocapitalize="off" spellcheck="false" aria-label="x"></span>`;
        } else if ('angles' === a.type) {
            // a.svg is generated by the server (sketch without solution)
            const fields = a.fields.map((f, i) => `<label class="st-angin"><span>${esc(f.label)}&nbsp;=</span><input data-k="${t.id}" data-col="${i}" inputmode="decimal" autocomplete="off" aria-label="${esc(f.label)}"><span>${esc(f.unit)}</span></label>`).join('');

            return `<li class="st-task st-wide st-ang" data-task="${t.id}"><span class="st-nr">${ti + 1}</span><div class="st-body"><span class="st-q">${t.q}</span><div class="st-angfig">${a.svg}</div><div class="st-angins">${fields}</div></div></li>`;
        } else if ('terms' === a.type) {
            return termsHtml(t, ti);
        } else if ('formula' === a.type) {
            return formulaHtml(t, ti);
        } else if ('cloze' === a.type) {
            return clozeHtml(t, ti);
        } else if ('sort' === a.type) {
            return sortHtml(t, ti);
        } else if ('points' === a.type || 'triangle' === a.type || 'symmetry' === a.type) {
            return `<li class="st-task st-wide st-geo${'triangle' === a.type ? ' st-tri' : ''}${'symmetry' === a.type ? ' st-sym' : ''}" data-task="${t.id}"><span class="st-nr">${ti + 1}</span><div class="st-body"><span class="st-q">${t.q}</span>${boardHtml(t)}</div></li>`;
        } else if ('table' === a.type) {
            const cell = (c, i, row) => {
                if (c.ref) {
                    return `<td class="st-ref">${c[row]}</td>`;
                }

                if (c.ask !== row) {
                    return `<td>${c[row]}</td>`;
                }

                return `<td class="st-in"><input data-k="${t.id}" data-col="${i}" inputmode="decimal" autocomplete="off" aria-label="${esc(row === 'top' ? a.name : tx('share'))}, ${tx('column', i + 1)}"><span class="st-unit">${esc(c.unit)}</span></td>`;
            };

            return `<li class="st-task st-wide" data-task="${t.id}"><span class="st-nr">${ti + 1}</span><div class="st-body"><div class="st-tblwrap"><table class="st-table"><tr><th>${esc(a.name)}</th>${a.cols.map((c, i) => cell(c, i, 'top')).join('')}</tr><tr><th>${tx('share')}</th>${a.cols.map((c, i) => cell(c, i, 'bot')).join('')}</tr></table></div></div></li>`;
        }

        // t.q is generated by the server and contains only numbers and fraction markup
        return `<li class="st-task" data-task="${t.id}"><span class="st-nr">${ti + 1}</span><div class="st-body"><span class="st-q">${t.q}</span> ${input}</div></li>`;
    }

    /* ---------- Drawing board for reflections, rotations and translations (answer type "points") ---------- */

    const LETTERS = 'ABCDEFGH';
    const PRIME = '′';

    function boardHtml(t) {
        const n = t.a.draw.n;
        // Image points A′, B′, …; triangle constructions: the vertices A, B, C
        const names = t.a.draw.names || null;
        const chips = Array.from({length: n}, (_, i) => `<button type="button" class="st-chip" data-chip="${i}">${names ? esc(names[i]) : LETTERS[i] + PRIME}</button>`).join('');

        // Symmetry card: axes as lines, the centre Z, or "no symmetry"
        if (t.a.draw.sym) {
            return `<div class="st-board st-symboard" data-draw="${esc(JSON.stringify(t.a.draw))}">
                <div class="st-chips" role="group" aria-label="${tx('symCenter')}"><button type="button" class="st-chip" data-sym-mode="axis" aria-pressed="true">${tx('symAxis')}</button><button type="button" class="st-chip" data-sym-mode="z" aria-pressed="false">Z</button><button type="button" class="st-chip st-chip-none" data-sym-none aria-pressed="false">${tx('symNone')}</button><button type="button" class="st-link" data-sym-undo>${tx('symUndo')}</button><button type="button" class="st-link st-clear" data-clear>${tx('symClear')}</button></div>
                <div class="st-geo-hint">${tx('symHint')}</div>
                <svg class="st-symsvg" role="img" aria-label="${esc(tx('symCenter'))}"></svg>
                <input type="hidden" data-k="${t.id}" data-pts="1" data-edges="1" data-sym="1">
            </div>`;
        }

        // Construction (without squares): GeoGebra instead of the own board
        if (t.a.draw.free) {
            return `<div class="st-board st-ggb" data-draw="${esc(JSON.stringify(t.a.draw))}">
                <div class="st-chips" role="group" aria-label="${tx(names ? 'vertices' : 'imagePoints')}">${chips}<button type="button" class="st-link st-clear" data-clear>${tx('clearPoints')}</button><button type="button" class="st-link st-help-lines" data-help-lines aria-pressed="false">${tx('helpHide')}</button></div>
                <div class="st-geo-hint">${tx(t.a.draw.tri ? 'triHint' : 'ggbHint')}</div>
                <div class="st-ggb-wrap"><div class="st-ggb-app"></div><div class="st-ggb-msg" aria-live="polite">${tx('ggbLoading')}</div></div>
                <input type="hidden" data-k="${t.id}" data-pts="${n}" data-edges="1">
            </div>`;
        }

        // Geodreieck for reflections (axis or point, no rotation angle)
        const geo = hasGeo(t.a.draw) && t.a.draw.noGeo
            ? `<div class="st-geotools"><button type="button" class="st-opt st-geo-btn" disabled aria-disabled="true" aria-label="${esc(tx('geoOff'))}" title="${esc(tx('geoOff'))}">${GEO_ICON}</button><span class="st-geo-hint">${tx('geoOff')}</span></div>`
            : hasGeo(t.a.draw)
            ? `<div class="st-geotools"><button type="button" class="st-opt st-geo-btn" data-geo aria-pressed="false" aria-label="${esc(tx('geoShow'))}" title="${esc(tx('geoShow'))}">${GEO_ICON}</button><span class="st-geo-rot" hidden><button type="button" class="st-opt" data-geo-rot="-45" aria-label="${tx('geoLeft')}">↺</button><button type="button" class="st-opt" data-geo-rot="45" aria-label="${tx('geoRight')}">↻</button><span class="st-geo-hint">${tx('geoHint')}</span></span></div>`
            : '';


        return `<div class="st-board" data-draw="${esc(JSON.stringify(t.a.draw))}">
            <div class="st-chips" role="group" aria-label="${tx('imagePoints')}">${chips}<button type="button" class="st-link st-clear" data-clear>${tx('clearPoints')}</button></div>${geo}
            <svg class="st-svg" role="img" aria-label="${esc(tx('board').replace(/&nbsp;/g, ' '))}"></svg>
            <input type="hidden" data-k="${t.id}" data-pts="${n}">
        </div>`;
    }

    // Button icon: Geodreieck with scale and centre line
    const GEO_ICON = '<svg viewBox="0 0 34 19" width="34" height="19" aria-hidden="true" focusable="false"><path d="M2 2.5h30L17 17.5z" fill="currentColor" fill-opacity=".15" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M17 2.5v12.5" fill="none" stroke="currentColor" stroke-width="1.1" stroke-dasharray="2 1.5"/><path d="M7 2.5v2.6M12 2.5v2.6M22 2.5v2.6M27 2.5v2.6M9.5 2.5v1.5M14.5 2.5v1.5M19.5 2.5v1.5M24.5 2.5v1.5" fill="none" stroke="currentColor" stroke-width="1"/></svg>';

    /**
     * Position (0 … 1) on the axis a → b for its name: as far as possible from the figure, the
     * end of the axis on a tie. Same rule as BoardSvg::axisLabelT() for the printed sheets.
     */
    function axisLabelT(a, b, pts) {
        const segDist = (c, p, q) => {
            const dx = q[0] - p[0];
            const dy = q[1] - p[1];
            const len = dx * dx + dy * dy;
            const u = len > 0 ? Math.max(0, Math.min(1, ((c[0] - p[0]) * dx + (c[1] - p[1]) * dy) / len)) : 0;

            return Math.hypot(c[0] - p[0] - u * dx, c[1] - p[1] - u * dy);
        };
        let best = 0.86;
        let bestDist = -1;

        for (const t of [0.92, 0.86, 0.08, 0.14, 0.75, 0.25, 0.62, 0.38, 0.5]) {
            const c = [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t];
            let dist = Infinity;

            pts.forEach((p, i) => {
                dist = Math.min(dist, segDist(c, p, pts[(i + 1) % pts.length]));
            });

            if (dist > bestDist + 0.25) {
                best = t;
                bestDist = dist;
            }
        }

        return best;
    }

    const hasGeo = (d) => !!d.seg || (!!d.center && !d.ang && !d.vec);

    /**
     * Geodreieck (hypotenuse 16 cm) in its own coordinates: zero point at the origin,
     * hypotenuse along x, right angle on +y. mm = pixels per millimetre.
     */
    function geoTriangle(mm) {
        const r = (v) => +(v * mm).toFixed(2);
        const pol = (rad, deg) => [r(rad * Math.cos(deg * Math.PI / 180)), r(rad * Math.sin(deg * Math.PI / 180))];
        let lines = '';
        let fine = '';
        let text = '';

        // Millimetre scale with centimetre numbers
        for (let k = -70; k <= 70; ++k) {
            const len = 0 === k % 10 ? 3.2 : (0 === k % 5 ? 2.5 : 1.5);
            if (0 === k % 5) {
                lines += `M${r(k)} 0V${r(len)}`;
            } else {
                fine += `M${r(k)} 0V${r(len)}`;
            }

            if (0 === k % 10) {
                text += `<text x="${r(k)}" y="${r(6.6)}">${Math.abs(k / 10)}</text>`;
            }
        }

        // Parallels every 5 mm
        for (let y = 5; y <= 35; y += 5) {
            fine += `M${r(-(80 - y) + 1)} ${r(y)}H${r(80 - y - 1)}`;
        }

        // Centre line
        lines += `M0 ${r(8)}V${r(80)}`;

        // Degree scale around the zero point
        for (let a = 1; a < 180; ++a) {
            const len = 0 === a % 10 ? 3.5 : (0 === a % 5 ? 3 : 2);
            const [x1, y1] = pol(44, a);
            const [x2, y2] = pol(44 + len, a);
            if (0 === a % 5) {
                lines += `M${x1} ${y1}L${x2} ${y2}`;
            } else {
                fine += `M${x1} ${y1}L${x2} ${y2}`;
            }

            if (0 === a % 10 && a > 10 && a < 170 && 90 !== a) {
                const [ix, iy] = pol(51, a);
                const [ox, oy] = pol(55.5, a);
                text += `<text x="${ix}" y="${iy}" transform="rotate(${a - 90} ${ix} ${iy})">${a}</text><text class="st-gdt-o" x="${ox}" y="${oy}" transform="rotate(${a - 90} ${ox} ${oy})">${180 - a}</text>`;
            }
        }

        const [nx, ny] = pol(51, 90);

        return `<polygon class="st-gdt-body" points="${r(-80)},0 ${r(80)},0 0,${r(80)}"/>`
            + `<path class="st-gdt-fine" d="${fine}"/><path class="st-gdt-line" d="${lines}"/>`
            + `<text x="${nx}" y="${ny}">90</text>${text}`
            // Handles close to the zero point, so they stay on the board
            + `<circle class="st-gdt-move" cx="0" cy="${r(18)}" r="9"/><path class="st-gdt-rotsym" d="M-5 ${r(18)}h10M0 ${r(18) - 5}v10"/>`
            + `<circle class="st-gdt-rot" cx="0" cy="${r(34)}" r="9"/><path class="st-gdt-rotsym" d="M-4 ${r(34) - 2}a4.5 4.5 0 1 1 1.5 5"/>`;
    }

    const parsePoints = (value, n) => {
        let v = [];

        try {
            v = JSON.parse(value || '[]');
        } catch (e) {
            v = [];
        }

        return Array.from({length: n}, (_, i) => (Array.isArray(v) && Array.isArray(v[i]) && 2 === v[i].length && Number.isFinite(+v[i][0]) && Number.isFinite(+v[i][1]) && null !== v[i][0] && null !== v[i][1] && !Array.isArray(v[i][0]) ? [+v[i][0], +v[i][1]] : null));
    };

    /* ---------- Terms: fields for terms and numbers, choices, multiplication cross ---------- */

    // Typed term as it looks on paper: x^2 → x², * → ·
    const fmtTerm = (v) => esc(v).replace(/\^\s*(\d)/g, '<sup>$1</sup>').replace(/\*/g, '·').replace(/-/g, '−');

    function termsHtml(t, ti) {
        const a = t.a;
        const field = (f, i) => {
            const tag = f.tag ? `<span class="st-ttag">${tx('tag_' + f.tag)}</span>` : '';

            if ('choice' === f.kind) {
                return `<div class="st-trow" data-row="${i}">${tag}<span class="st-tq">${f.prompt}</span><span class="st-choice" role="group"><button type="button" class="st-opt" data-pick="0">${tx('opt_sum')}</button><button type="button" class="st-opt" data-pick="1">${tx('opt_product')}</button></span><input type="hidden" data-k="${t.id}" data-col="${i}"></div>`;
            }

            const num = 'num' === f.kind;
            const attrs = num ? 'inputmode="decimal"' : 'inputmode="text" autocapitalize="off" spellcheck="false"';

            return `<div class="st-trow" data-row="${i}">${tag}<span class="st-tq">${f.prompt || ''}</span><span class="st-tin"><input class="${num ? 'st-tnum' : 'st-term'}" data-k="${t.id}" data-col="${i}" ${attrs} autocomplete="off" aria-label="${esc((f.prompt || '').replace(/<[^>]+>/g, ''))}">${f.unit ? `<span class="st-unit">${esc(f.unit)}</span>` : ''}</span>${num ? '' : '<span class="st-prev" aria-hidden="true"></span>'}</div>`;
        };

        let body;

        if (a.kreuz) {
            // Multiplication cross: given numbers, fields, the left headers repeat the top ones
            const cell = (c) => {
                if (undefined !== c.f) {
                    return `<td class="st-kin"><input class="st-tnum" data-k="${t.id}" data-col="${c.f}" inputmode="decimal" autocomplete="off" aria-label="${tx('column', c.f + 1)}"></td>`;
                }

                return undefined !== c.m ? `<td class="st-kmir" data-mirror="${c.m}"></td>` : `<td>${esc(c.t)}</td>`;
            };
            const total = a.kreuz[3].total;
            body = `<table class="st-kreuz">${[0, 1, 2].map((r) => `<tr>${a.kreuz[r].map(cell).join('')}</tr>`).join('')}</table>${field(a.fields[total], total)}`;
        } else {
            body = a.fields.map(field).join('');
        }

        const keys = a.fields.some((f) => 'term' === f.kind)
            ? `<div class="st-keys">${[['²', 'x²'], ['³', 'x³'], ['(', '('], [')', ')']].map(([k, label]) => `<button type="button" class="st-key" data-key="${k}" tabindex="-1">${label}</button>`).join('')}</div>`
            : '';

        return `<li class="st-task st-wide st-terms" data-task="${t.id}"><span class="st-nr">${ti + 1}</span><div class="st-body"><span class="st-q">${t.q}</span>${a.svg ? `<div class="st-binfig-wrap">${a.svg}</div>` : ''}<div class="st-tfields">${body}</div>${keys}</div></li>`;
    }

    /* ---------- Spreadsheet formulas (answer type "formula"): a table, a formula per yellow cell, choices ---------- */

    // A note of the server: "reason|argument|argument" (why a formula is not right)
    const noteText = (note) => {
        const [code, ...args] = String(note).split('|');

        return tx('note_' + code, ...args.map(esc));
    };

    const colName = (n) => {
        let s = '';

        for (; n > 0; n = Math.floor((n - 1) / 26)) {
            s = String.fromCharCode(65 + ((n - 1) % 26)) + s;
        }

        return s;
    };

    /* ---------- Formulas: list of functions, hint to the arguments and coloured references, as in Excel ---------- */

    // Names of the arguments: de, fr, it, en
    const FX_ARGS = {
        num: ['Zahl', 'nombre', 'numero', 'number'], val: ['Wert', 'valeur', 'valore', 'value'], dig: ['Anzahl_Stellen', 'nb_chiffres', 'num_cifre', 'num_digits'],
        mul: ['Vielfaches', 'multiple', 'multiplo', 'multiple'], pow: ['Potenz', 'puissance', 'potenza', 'power'],
        test: ['Wahrheitstest', 'test_logique', 'test', 'logical_test'], then: ['Wert_wenn_wahr', 'valeur_si_vrai', 'se_vero', 'value_if_true'], else: ['Wert_wenn_falsch', 'valeur_si_faux', 'se_falso', 'value_if_false'],
        log: ['Wahrheitswert', 'valeur_logique', 'logico', 'logical'], rng: ['Bereich', 'plage', 'intervallo', 'range'], crit: ['Kriterien', 'critère', 'criterio', 'criteria'],
        srng: ['Summe_Bereich', 'plage_somme', 'int_somma', 'sum_range'], arng: ['Mittelwert_Bereich', 'plage_moyenne', 'int_media', 'average_range'],
        xrng: ['Max_Bereich', 'plage_max', 'int_max', 'max_range'], nrng: ['Min_Bereich', 'plage_min', 'int_min', 'min_range'],
        crng: ['Kriterien_Bereich', 'plage_critères', 'int_criteri', 'criteria_range'], ref: ['Bezug', 'référence', 'rif', 'ref'], ord: ['Reihenfolge', 'ordre', 'ordine', 'order'],
        arr: ['Matrix', 'matrice', 'matrice', 'array'], k: ['k', 'k', 'k', 'k'],
    };

    // The functions of Task\Excel\FormulaEvaluator: English name, arguments, repeated arguments, number of optional arguments at the end, description (de, fr, it, en)
    const FX = {
        SUMME: ['SUM', [], ['num'], 0, ['Zählt alle Zahlen zusammen.', 'Additionne tous les nombres.', 'Somma tutti i numeri.', 'Adds all the numbers.']],
        MITTELWERT: ['AVERAGE', [], ['num'], 0, ['Berechnet den Durchschnitt.', 'Calcule la moyenne.', 'Calcola la media.', 'Returns the average.']],
        MIN: ['MIN', [], ['num'], 0, ['Gibt den kleinsten Wert zurück.', 'Renvoie la plus petite valeur.', 'Restituisce il valore più piccolo.', 'Returns the smallest value.']],
        MAX: ['MAX', [], ['num'], 0, ['Gibt den grössten Wert zurück.', 'Renvoie la plus grande valeur.', 'Restituisce il valore più grande.', 'Returns the largest value.']],
        ANZAHL: ['COUNT', [], ['val'], 0, ['Zählt die Zellen, die Zahlen enthalten.', 'Compte les cellules qui contiennent des nombres.', 'Conta le celle che contengono numeri.', 'Counts the cells that contain numbers.']],
        ANZAHL2: ['COUNTA', [], ['val'], 0, ['Zählt die Zellen, die nicht leer sind.', 'Compte les cellules qui ne sont pas vides.', 'Conta le celle non vuote.', 'Counts the cells that are not empty.']],
        PRODUKT: ['PRODUCT', [], ['num'], 0, ['Multipliziert alle Zahlen.', 'Multiplie tous les nombres.', 'Moltiplica tutti i numeri.', 'Multiplies all the numbers.']],
        RUNDEN: ['ROUND', ['num', 'dig'], [], 0, ['Rundet auf die angegebene Anzahl Stellen.', 'Arrondit au nombre de chiffres indiqué.', 'Arrotonda al numero di cifre indicato.', 'Rounds to the given number of digits.']],
        AUFRUNDEN: ['ROUNDUP', ['num', 'dig'], [], 0, ['Rundet immer auf.', 'Arrondit toujours vers le haut.', 'Arrotonda sempre per eccesso.', 'Always rounds up.']],
        ABRUNDEN: ['ROUNDDOWN', ['num', 'dig'], [], 0, ['Rundet immer ab.', 'Arrondit toujours vers le bas.', 'Arrotonda sempre per difetto.', 'Always rounds down.']],
        VRUNDEN: ['MROUND', ['num', 'mul'], [], 0, ['Rundet auf ein Vielfaches, zum Beispiel auf 0.05.', 'Arrondit à un multiple, par exemple à 0.05.', 'Arrotonda a un multiplo, ad esempio a 0.05.', 'Rounds to a multiple, for example to 0.05.']],
        GANZZAHL: ['INT', ['num'], [], 0, ['Rundet auf die nächstkleinere ganze Zahl ab.', 'Arrondit à l’entier inférieur.', 'Arrotonda all’intero inferiore.', 'Rounds down to the nearest whole number.']],
        ABS: ['ABS', ['num'], [], 0, ['Gibt den Betrag einer Zahl zurück (ohne Vorzeichen).', 'Renvoie la valeur absolue d’un nombre.', 'Restituisce il valore assoluto di un numero.', 'Returns the absolute value of a number.']],
        WURZEL: ['SQRT', ['num'], [], 0, ['Zieht die Quadratwurzel.', 'Calcule la racine carrée.', 'Calcola la radice quadrata.', 'Returns the square root.']],
        POTENZ: ['POWER', ['num', 'pow'], [], 0, ['Rechnet eine Zahl hoch eine andere.', 'Élève un nombre à une puissance.', 'Eleva un numero a potenza.', 'Raises a number to a power.']],
        PI: ['PI', [], [], 0, ['Gibt die Kreiszahl 3.14159… zurück.', 'Renvoie le nombre 3.14159…', 'Restituisce il numero 3.14159…', 'Returns the number 3.14159…']],
        WENN: ['IF', ['test', 'then', 'else'], [], 1, ['Prüft eine Bedingung und gibt je nach Ergebnis einen von zwei Werten zurück.', 'Teste une condition et renvoie l’une de deux valeurs.', 'Verifica una condizione e restituisce uno di due valori.', 'Checks a condition and returns one of two values.']],
        UND: ['AND', [], ['log'], 0, ['Ist wahr, wenn alle Bedingungen wahr sind.', 'Vrai si toutes les conditions sont vraies.', 'Vero se tutte le condizioni sono vere.', 'True if all conditions are true.']],
        ODER: ['OR', [], ['log'], 0, ['Ist wahr, wenn mindestens eine Bedingung wahr ist.', 'Vrai si au moins une condition est vraie.', 'Vero se almeno una condizione è vera.', 'True if at least one condition is true.']],
        SUMMEWENN: ['SUMIF', ['rng', 'crit', 'srng'], [], 1, ['Zählt die Zahlen zusammen, die zu einem Kriterium passen.', 'Additionne les nombres qui répondent à un critère.', 'Somma i numeri che soddisfano un criterio.', 'Adds the numbers that meet one criterion.']],
        SUMMEWENNS: ['SUMIFS', ['srng'], ['crng', 'crit'], 0, ['Zählt die Zahlen zusammen, die zu allen Kriterien passen.', 'Additionne les nombres qui répondent à tous les critères.', 'Somma i numeri che soddisfano tutti i criteri.', 'Adds the numbers that meet all criteria.']],
        MITTELWERTWENN: ['AVERAGEIF', ['rng', 'crit', 'arng'], [], 1, ['Durchschnitt der Zahlen, die zu einem Kriterium passen.', 'Moyenne des nombres qui répondent à un critère.', 'Media dei numeri che soddisfano un criterio.', 'Average of the numbers that meet one criterion.']],
        MITTELWERTWENNS: ['AVERAGEIFS', ['arng'], ['crng', 'crit'], 0, ['Durchschnitt der Zahlen, die zu allen Kriterien passen.', 'Moyenne des nombres qui répondent à tous les critères.', 'Media dei numeri che soddisfano tutti i criteri.', 'Average of the numbers that meet all criteria.']],
        'ZÄHLENWENN': ['COUNTIF', ['rng', 'crit'], [], 0, ['Zählt die Zellen, die zu einem Kriterium passen.', 'Compte les cellules qui répondent à un critère.', 'Conta le celle che soddisfano un criterio.', 'Counts the cells that meet one criterion.']],
        'ZÄHLENWENNS': ['COUNTIFS', [], ['crng', 'crit'], 0, ['Zählt die Zeilen, die zu allen Kriterien passen.', 'Compte les lignes qui répondent à tous les critères.', 'Conta le righe che soddisfano tutti i criteri.', 'Counts the rows that meet all criteria.']],
        MAXWENNS: ['MAXIFS', ['xrng'], ['crng', 'crit'], 0, ['Grösster Wert der Zahlen, die zu allen Kriterien passen.', 'Plus grande valeur parmi les nombres qui répondent aux critères.', 'Valore più grande tra i numeri che soddisfano i criteri.', 'Largest value among the numbers that meet all criteria.']],
        MINWENNS: ['MINIFS', ['nrng'], ['crng', 'crit'], 0, ['Kleinster Wert der Zahlen, die zu allen Kriterien passen.', 'Plus petite valeur parmi les nombres qui répondent aux critères.', 'Valore più piccolo tra i numeri che soddisfano i criteri.', 'Smallest value among the numbers that meet all criteria.']],
        RANG: ['RANK', ['num', 'ref', 'ord'], [], 1, ['Gibt den Rang einer Zahl in einer Liste zurück.', 'Renvoie le rang d’un nombre dans une liste.', 'Restituisce il rango di un numero in un elenco.', 'Returns the rank of a number in a list.']],
        'KGRÖSSTE': ['LARGE', ['arr', 'k'], [], 0, ['Gibt den k-grössten Wert zurück, zum Beispiel den zweitgrössten.', 'Renvoie la k-ième plus grande valeur.', 'Restituisce il k-esimo valore più grande.', 'Returns the k-th largest value.']],
        KKLEINSTE: ['SMALL', ['arr', 'k'], [], 0, ['Gibt den k-kleinsten Wert zurück, zum Beispiel den zweitkleinsten.', 'Renvoie la k-ième plus petite valeur.', 'Restituisce il k-esimo valore più piccolo.', 'Returns the k-th smallest value.']],
    };

    const FX_WORD = 'A-Za-zÄÖÜäöü';
    const fxLang = () => Math.max(0, ['de', 'fr', 'it', 'en'].indexOf(lang));
    const fxUpper = (s) => s.toUpperCase();
    const fxPlain = (s) => s.replace(/Ä/g, 'AE').replace(/Ö/g, 'OE').replace(/Ü/g, 'UE');

    // German name of a function, typed in German (also ZAEHLENWENN) or in English
    const fxKey = (name) => {
        const n = fxUpper(name);

        return FX[n] ? n : Object.keys(FX).find((k) => fxPlain(k) === n || FX[k][0] === n) || null;
    };

    // Functions that begin with what is typed: German names, in English the English ones; the other language only if nothing else fits
    const fxMatches = (prefix) => {
        const p = fxUpper(prefix);
        const de = Object.keys(FX).filter((k) => k.startsWith(p) || fxPlain(k).startsWith(p)).map((k) => ({key: k, label: k}));
        const en = Object.keys(FX).filter((k) => FX[k][0].startsWith(p)).map((k) => ({key: k, label: FX[k][0]}));
        const [first, second] = 'en' === lang ? [en, de] : [de, en];

        return (first.length ? first : second).sort((a, b) => a.label.localeCompare(b.label)).slice(0, 8);
    };

    // Where the cursor is: in a name that is being typed (word) and in which argument of which function (call)
    const fxContext = (value, caret) => {
        const before = value.slice(0, caret);

        if (!before.startsWith('=')) {
            return null;
        }

        const stack = [];
        let quote = false;

        for (let i = 1; i < before.length; i++) {
            const ch = before[i];

            if ('"' === ch) {
                quote = !quote;
            } else if (!quote && '(' === ch) {
                const m = new RegExp(`([${FX_WORD}][${FX_WORD}0-9.]*)$`).exec(before.slice(0, i));
                stack.push({name: m ? m[1] : '', arg: 0});
            } else if (!quote && ')' === ch) {
                stack.pop();
            } else if (!quote && (';' === ch || ',' === ch) && stack.length) {
                stack[stack.length - 1].arg++;
            }
        }

        if (quote) {
            return null;
        }

        const m = new RegExp(`(?:^|[^${FX_WORD}0-9.$:])([${FX_WORD}][${FX_WORD}0-9.]*)$`).exec(before);
        const after = value.slice(caret, caret + 1);
        // B2 and AB12 are cells, not the beginning of a name
        const word = m && !/^[A-Za-z]{1,3}\d+$/.test(m[1]) && !new RegExp(`[${FX_WORD}0-9]`).test(after) ? m[1] : null;
        const top = stack[stack.length - 1];
        const key = top ? fxKey(top.name) : null;

        return {word, call: key ? {key, label: 'en' === lang ? FX[key][0] : key, arg: top.arg} : null};
    };

    // NAME(argument; argument; …) with the argument the cursor is in
    const fxSignature = (call) => {
        const [, fixed, rep, optional] = FX[call.key];
        const li = fxLang();
        const name = (token, n) => FX_ARGS[token][li] + (n || '');
        const args = fixed.map((token, i) => (i >= fixed.length - optional ? `[${name(token)}]` : name(token)));
        let more = false;

        if (rep.length) {
            const groups = Math.max(1, Math.floor(Math.max(0, call.arg - fixed.length) / rep.length) + 1);

            for (let g = 1; g <= groups; g++) {
                rep.forEach((token) => args.push(name(token, g)));
            }

            more = true;
        }

        const html = args.map((a, i) => (i === call.arg ? `<b>${esc(a)}</b>` : esc(a))).join('; ');

        return `<span class="st-fxsig"><span class="st-fxname">${esc(call.label)}</span>(${html}${more ? '; …' : ''})</span><span class="st-fxdesc">${esc(FX[call.key][4][li])}</span>`;
    };

    // Cells and ranges of a formula, in the order they appear: [[cell, …], …]
    const fxRefs = (value) => {
        if (!value.startsWith('=')) {
            return [];
        }

        const refs = [];
        const seen = new Set();
        const num = (letters) => [...letters.toUpperCase()].reduce((n, c) => n * 26 + c.charCodeAt(0) - 64, 0);
        const re = new RegExp(`(^|[^${FX_WORD}0-9.])\\$?([A-Za-z]{1,2})\\$?(\\d{1,3})(?::\\$?([A-Za-z]{1,2})\\$?(\\d{1,3}))?(?![${FX_WORD}0-9(])`, 'g');

        for (const m of value.replace(/"[^"]*"?/g, (s) => ' '.repeat(s.length)).matchAll(re)) {
            const c1 = num(m[2]);
            const c2 = m[4] ? num(m[4]) : c1;
            const r1 = +m[3];
            const r2 = m[5] ? +m[5] : r1;
            const id = `${Math.min(c1, c2)}.${Math.min(r1, r2)}.${Math.max(c1, c2)}.${Math.max(r1, r2)}`;

            if (seen.has(id) || (Math.abs(c2 - c1) + 1) * (Math.abs(r2 - r1) + 1) > 400) {
                continue;
            }

            seen.add(id);
            const cells = [];

            for (let c = Math.min(c1, c2); c <= Math.max(c1, c2); c++) {
                for (let r = Math.min(r1, r2); r <= Math.max(r1, r2); r++) {
                    cells.push(colName(c) + r);
                }
            }

            refs.push(cells);
        }

        return refs;
    };

    /* fx-engine:start */

    // Formulas calculated in the browser, only to show their result in the table while they are typed. The rules are those of
    // Task\Excel\FormulaParser and FormulaEvaluator (tests/fixtures/excel-formulas.json keeps both in step). Whether a formula
    // is right is decided on the server alone; nothing here knows a solution.
    class FxError extends Error {
        constructor(reason, args = []) {
            super(reason);
            this.reason = reason;
            this.args = args;
        }
    }

    // Function => least number of arguments
    const FX_MIN = {
        SUMME: 1, MITTELWERT: 1, MIN: 1, MAX: 1, ANZAHL: 1, ANZAHL2: 1, PRODUKT: 1,
        RUNDEN: 2, AUFRUNDEN: 2, ABRUNDEN: 2, VRUNDEN: 2, GANZZAHL: 1, ABS: 1, WURZEL: 1, POTENZ: 2, PI: 0,
        WENN: 2, UND: 1, ODER: 1,
        SUMMEWENN: 2, SUMMEWENNS: 3, MITTELWERTWENN: 2, MITTELWERTWENNS: 3, 'ZÄHLENWENN': 2, 'ZÄHLENWENNS': 2,
        MAXWENNS: 3, MINWENNS: 3, RANG: 2, 'KGRÖSSTE': 2, KKLEINSTE: 2,
    };

    const FX_ALIASES = {
        SUM: 'SUMME', AVERAGE: 'MITTELWERT', COUNT: 'ANZAHL', COUNTA: 'ANZAHL2', PRODUCT: 'PRODUKT',
        ROUND: 'RUNDEN', ROUNDUP: 'AUFRUNDEN', ROUNDDOWN: 'ABRUNDEN', MROUND: 'VRUNDEN', INT: 'GANZZAHL',
        SQRT: 'WURZEL', POWER: 'POTENZ', IF: 'WENN', AND: 'UND', OR: 'ODER',
        SUMIF: 'SUMMEWENN', SUMIFS: 'SUMMEWENNS', AVERAGEIF: 'MITTELWERTWENN', AVERAGEIFS: 'MITTELWERTWENNS',
        COUNTIF: 'ZÄHLENWENN', COUNTIFS: 'ZÄHLENWENNS', MAXIFS: 'MAXWENNS', MINIFS: 'MINWENNS',
        RANK: 'RANG', 'RANK.EQ': 'RANG', 'RANG.GLEICH': 'RANG', LARGE: 'KGRÖSSTE', SMALL: 'KKLEINSTE',
        ZAEHLENWENN: 'ZÄHLENWENN', ZAEHLENWENNS: 'ZÄHLENWENNS', ZAHLENWENN: 'ZÄHLENWENN', ZAHLENWENNS: 'ZÄHLENWENNS',
        KGROESSTE: 'KGRÖSSTE',
    };

    const fxColNum = (letters) => [...letters].reduce((n, c) => n * 26 + c.charCodeAt(0) - 64, 0);

    // "$B$2" => [column, row, column fixed, row fixed]
    const fxRef = (text) => {
        const m = /^(\$?)([A-Z]{1,2})(\$?)(\d{1,4})$/.exec(text.toUpperCase());

        return m ? [fxColNum(m[2]), +m[4], '' !== m[1], '' !== m[3]] : null;
    };

    const fxTokenize = (s) => {
        const out = [];
        let i = 0;

        while (i < s.length) {
            const rest = s.slice(i);
            let m;

            if ((m = /^\s+/.exec(rest))) {
                i += m[0].length;
            } else if ('"' === rest[0]) {
                const end = rest.indexOf('"', 1);

                if (end < 0) {
                    throw new FxError('quote');
                }

                out.push(['str', rest.slice(1, end), rest.slice(0, end + 1)]);
                i += end + 1;
            } else if ((m = /^\d+(\.\d+)?/.exec(rest))) {
                out.push(['num', parseFloat(m[0]), m[0]]);
                i += m[0].length;
            } else if ((m = /^\$?[A-Za-z]{1,2}\$?\d{1,4}(?![A-Za-z0-9_.])/.exec(rest))) {
                out.push(['ref', fxRef(m[0]), m[0].toUpperCase()]);
                i += m[0].length;
            } else if ((m = /^[\p{L}_][\p{L}\d_.]*/u.exec(rest))) {
                out.push(['id', m[0].toUpperCase(), m[0]]);
                i += m[0].length;
            } else if ((m = /^(<=|>=|<>|[-+*/^&=<>%():;,])/.exec(rest))) {
                out.push(['op', m[0], m[0]]);
                i += m[0].length;
            } else {
                throw new FxError('char', [[...rest][0]]);
            }
        }

        return out;
    };

    // "=B2*C2" => tree of ['num', v], ['str', v], ['ref', ref], ['range', ref, ref], ['neg', node], ['bin', op, left, right], ['fn', NAME, args]
    const fxParse = (formula) => {
        const src = formula.trim();

        if ('=' !== src[0]) {
            throw new FxError('noeq');
        }

        if ([...src].length > 300) {
            throw new FxError('syntax');
        }

        const tokens = fxTokenize(src.slice(1));
        let pos = 0;

        if (!tokens.length) {
            throw new FxError('incomplete');
        }

        const is = (op) => pos < tokens.length && 'op' === tokens[pos][0] && op === tokens[pos][1];
        const isAny = (ops) => pos < tokens.length && 'op' === tokens[pos][0] && ops.includes(tokens[pos][1]);

        const close = () => {
            if (!is(')')) {
                throw new FxError('paren');
            }

            pos++;
        };

        const level = (ops, next) => () => {
            let left = next();

            while (isAny(ops)) {
                const op = tokens[pos++][1];
                left = ['bin', op, left, next()];
            }

            return left;
        };

        const primary = () => {
            const t = tokens[pos];

            if (undefined === t) {
                throw new FxError('incomplete');
            }

            pos++;

            if ('num' === t[0] || 'str' === t[0]) {
                return [t[0], t[1]];
            }

            if ('ref' === t[0]) {
                if (!is(':')) {
                    return ['ref', t[1]];
                }

                pos++;
                const end = tokens[pos];

                if (undefined === end || 'ref' !== end[0]) {
                    throw new FxError('range');
                }

                pos++;

                return ['range', t[1], end[1]];
            }

            if ('id' === t[0]) {
                if (!is('(')) {
                    if ('WAHR' === t[1] || 'TRUE' === t[1]) {
                        return ['num', 1];
                    }

                    if ('FALSCH' === t[1] || 'FALSE' === t[1]) {
                        return ['num', 0];
                    }

                    throw new FxError('word', [t[2]]);
                }

                pos++;
                const args = [];

                if (!is(')')) {
                    for (;;) {
                        args.push(comparison());

                        if (!isAny([';', ','])) {
                            break;
                        }

                        pos++;
                    }
                }

                close();

                return ['fn', t[1], args];
            }

            if ('op' === t[0] && '(' === t[1]) {
                const node = comparison();
                close();

                return node;
            }

            throw new FxError('unexpected', [String(t[2])]);
        };

        const unary = () => {
            if (is('-')) {
                pos++;

                return ['neg', unary()];
            }

            if (is('+')) {
                pos++;

                return unary();
            }

            let node = primary();

            while (is('%')) {
                pos++;
                node = ['bin', '/', node, ['num', 100]];
            }

            return node;
        };

        const power = level(['^'], unary);
        const product = level(['*', '/'], power);
        const sum = level(['+', '-'], product);
        const concat = level(['&'], sum);
        const comparison = level(['=', '<', '>', '<=', '>=', '<>'], concat);
        const node = comparison();

        if (pos < tokens.length) {
            throw ')' === tokens[pos][1] ? new FxError('paren') : new FxError('unexpected', [String(tokens[pos][2])]);
        }

        return node;
    };

    const fxFlat = (v) => (Array.isArray(v) ? v.flat(Infinity) : [v]);
    const fxScalar = (v) => (Array.isArray(v) ? (fxFlat(v)[0] ?? null) : v);
    const fxNumeric = (s) => /^[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?$/.test(s.trim());

    const fxNum = (v) => {
        if (null === v || undefined === v || '' === v) {
            return 0;
        }

        if ('number' === typeof v) {
            return v;
        }

        if ('string' === typeof v && fxNumeric(v)) {
            return parseFloat(v.trim());
        }

        throw new FxError('text', [[...String(v)].slice(0, 30).join('')]);
    };

    // Rounds half away from zero, as Excel does
    const fxRound = (x, digits, mode = '') => {
        const f = 10 ** digits;
        const y = Math.abs(x) * f;
        const r = 'up' === mode ? Math.ceil(y - 1e-9) : ('down' === mode ? Math.floor(y + 1e-9) : Math.floor(y + 0.5 + 1e-9));

        return (x < 0 ? -1 : 1) * r / f;
    };

    const fxInt = (v, min, max) => {
        const x = fxNum(fxScalar(v));

        return Number.isFinite(x) ? Math.trunc(Math.max(min, Math.min(max, x))) : 0;
    };

    const fxNums = (args) => fxFlat(args).filter((v) => 'number' === typeof v);
    const fxSum = (list) => list.reduce((a, b) => a + b, 0);

    // ">=5", "<>w", "Sursee", 12 => test for a cell
    const fxCriterion = (c) => {
        if ('number' === typeof c) {
            return (v) => 'number' === typeof v && Math.abs(v - c) < 1e-9;
        }

        const m = /^(<=|>=|<>|<|>|=)?([\s\S]*)$/.exec(String(c ?? ''));
        const op = m[1] || '=';

        if (fxNumeric(m[2])) {
            const x = parseFloat(m[2].trim());

            return (v) => {
                if ('number' !== typeof v) {
                    return '<>' === op;
                }

                return {'=': Math.abs(v - x) < 1e-9, '<>': Math.abs(v - x) >= 1e-9, '<': v < x, '>': v > x, '<=': v <= x, '>=': v >= x}[op];
            };
        }

        const needle = m[2].toLowerCase();

        return (v) => ('=' === op ? String(v ?? '').toLowerCase() === needle : ('<>' === op ? String(v ?? '').toLowerCase() !== needle : false));
    };

    // Pairs of range and criterion => which rows fit all of them
    const fxMatching = (pairs, name) => {
        if (pairs.length < 2 || 0 !== pairs.length % 2) {
            throw new FxError('pairs', [name]);
        }

        const n = fxFlat(pairs[0]).length;
        const keep = new Array(n).fill(true);

        for (let i = 0; i < pairs.length; i += 2) {
            const range = fxFlat(pairs[i]);

            if (range.length !== n) {
                throw new FxError('ranges', [name]);
            }

            const test = fxCriterion(fxScalar(pairs[i + 1]));
            range.forEach((v, k) => {
                keep[k] = keep[k] && test(v);
            });
        }

        return keep;
    };

    const fxSelected = (range, keep, name) => {
        const values = fxFlat(range);

        if (values.length !== keep.length) {
            throw new FxError('ranges', [name]);
        }

        return values.filter((v, k) => keep[k] && 'number' === typeof v);
    };

    const fxCall = (name, a) => {
        const first = () => fxNum(fxScalar(a[0]));
        const ifs = () => fxSelected(a[0], fxMatching(a.slice(1), name), name);
        const one = () => fxSelected(a[2] ?? a[0], fxMatching(a.slice(0, 2), name), name);
        let n;

        switch (name) {
            case 'SUMME': return fxSum(fxNums(a));
            case 'PRODUKT': return fxNums(a).reduce((x, y) => x * y, 1);
            case 'ANZAHL': return fxNums(a).length;
            case 'ANZAHL2': return fxFlat(a).filter((v) => null !== v && undefined !== v && '' !== v).length;
            case 'MIN': n = fxNums(a);

                return n.length ? Math.min(...n) : 0;
            case 'MAX': n = fxNums(a);

                return n.length ? Math.max(...n) : 0;
            case 'MITTELWERT': n = fxNums(a);

                if (!n.length) {
                    throw new FxError('div0');
                }

                return fxSum(n) / n.length;
            case 'RUNDEN': return fxRound(first(), fxInt(a[1], -12, 12));
            case 'AUFRUNDEN': return fxRound(first(), fxInt(a[1], -12, 12), 'up');
            case 'ABRUNDEN': return fxRound(first(), fxInt(a[1], -12, 12), 'down');
            case 'VRUNDEN': n = fxNum(fxScalar(a[1]));

                return 0 === n ? 0 : Math.floor(first() / n + 0.5 + 1e-9) * n;
            case 'GANZZAHL': return Math.floor(first());
            case 'ABS': return Math.abs(first());
            case 'WURZEL': n = first();

                if (n < 0) {
                    throw new FxError('sqrt');
                }

                return Math.sqrt(n);
            case 'POTENZ': return first() ** fxNum(fxScalar(a[1]));
            case 'PI': return Math.PI;
            case 'WENN': return first() ? fxScalar(a[1]) : fxScalar(a[2] ?? 0);
            case 'UND': return fxFlat(a).map((v) => !!fxNum(v)).includes(false) ? 0 : 1;
            case 'ODER': return fxFlat(a).map((v) => !!fxNum(v)).includes(true) ? 1 : 0;
            case 'ZÄHLENWENNS': return fxMatching(a, name).filter(Boolean).length;
            case 'ZÄHLENWENN': return fxMatching(a.slice(0, 2), name).filter(Boolean).length;
            case 'SUMMEWENNS': return fxSum(ifs());
            case 'SUMMEWENN': return fxSum(one());
            case 'MITTELWERTWENNS':
            case 'MITTELWERTWENN': n = 'MITTELWERTWENNS' === name ? ifs() : one();

                if (!n.length) {
                    throw new FxError('div0');
                }

                return fxSum(n) / n.length;
            case 'MAXWENNS': n = ifs();

                return n.length ? Math.max(...n) : 0;
            case 'MINWENNS': n = ifs();

                return n.length ? Math.min(...n) : 0;
            case 'RANG': {
                const x = first();
                const asc = undefined !== a[2] && 0 !== fxNum(fxScalar(a[2]));

                return 1 + fxNums([a[1]]).filter((v) => (asc ? v < x - 1e-12 : v > x + 1e-12)).length;
            }
            case 'KGRÖSSTE':
            case 'KKLEINSTE': n = fxNums([a[0]]).sort((x, y) => ('KGRÖSSTE' === name ? y - x : x - y));

                return n[fxInt(a[1], 0, 1000) - 1] ?? 0;
        }

        throw new FxError('fn', [name]);
    };

    const fxBinary = (op, l, r) => {
        switch (op) {
            case '+': return fxNum(l) + fxNum(r);
            case '-': return fxNum(l) - fxNum(r);
            case '*': return fxNum(l) * fxNum(r);
            case '/':
                if (0 === fxNum(r)) {
                    throw new FxError('div0');
                }

                return fxNum(l) / fxNum(r);
            case '^': return fxNum(l) ** fxNum(r);
            case '&': return String(l ?? '') + String(r ?? '');
        }

        const a = 'string' === typeof l && !fxNumeric(l) ? l.toLowerCase() : fxNum(l);
        const b = 'string' === typeof r && !fxNumeric(r) ? r.toLowerCase() : fxNum(r);
        const same = a === b;
        // A text and a number are compared as texts
        const [x, y] = typeof a === typeof b ? [a, b] : [String(a), String(b)];

        return {'=': same, '<>': !same, '<': x < y, '>': x > y, '<=': x <= y, '>=': x >= y}[op] ? 1 : 0;
    };

    // A table: cells is {B2: value or {ast, dr}}; a formula is calculated when its cell is read (dr: rows it was filled down)
    const fxSheet = (cells) => {
        const memo = new Map();
        let depth = 0;

        const shift = (ref, dr) => [ref[0], ref[3] ? ref[1] : ref[1] + dr];

        const get = (col, row) => {
            const key = colName(col) + row;

            if (memo.has(key)) {
                const known = memo.get(key);

                if (known instanceof FxError) {
                    throw known;
                }

                return known;
            }

            let v = cells[key] ?? null;

            if (null !== v && 'object' === typeof v) {
                // A cell that needs itself reads as empty
                memo.set(key, null);

                try {
                    v = fxScalar(evaluate(v.ast, v.dr));
                } catch (e) {
                    memo.set(key, e);

                    throw e;
                }
            }

            memo.set(key, v);

            return v;
        };

        const node = (n, dr) => {
            switch (n[0]) {
                case 'num':
                case 'str':
                    return n[1];
                case 'ref': {
                    const [c, r] = shift(n[1], dr);

                    return r < 1 ? null : get(c, r);
                }
                case 'range': {
                    const [c1, r1] = shift(n[1], dr);
                    const [c2, r2] = shift(n[2], dr);

                    if (Math.abs(r2 - r1) > 200 || Math.abs(c2 - c1) > 40) {
                        throw new FxError('syntax');
                    }

                    const rows = [];

                    for (let r = Math.min(r1, r2); r <= Math.max(r1, r2); r++) {
                        const row = [];

                        for (let c = Math.min(c1, c2); c <= Math.max(c1, c2); c++) {
                            row.push(r < 1 ? null : get(c, r));
                        }

                        rows.push(row);
                    }

                    return rows;
                }
                case 'neg':
                    return -fxNum(fxScalar(evaluate(n[1], dr)));
                case 'bin':
                    return fxBinary(n[1], fxScalar(evaluate(n[2], dr)), fxScalar(evaluate(n[3], dr)));
                case 'fn': {
                    const name = FX_ALIASES[n[1]] ?? n[1];

                    if (!Object.prototype.hasOwnProperty.call(FX_MIN, name)) {
                        throw new FxError('fn', [n[1]]);
                    }

                    if (n[2].length < FX_MIN[name]) {
                        throw new FxError('args', [name]);
                    }

                    return fxCall(name, n[2].map((arg) => evaluate(arg, dr)));
                }
            }

            throw new FxError('syntax');
        };

        const evaluate = (n, dr = 0) => {
            if (++depth > 40) {
                depth = 0;

                throw new FxError('syntax');
            }

            try {
                return node(n, dr);
            } finally {
                depth = Math.max(0, depth - 1);
            }
        };

        return {get, evaluate: (ast, dr = 0) => fxScalar(evaluate(ast, dr))};
    };

    // A number as its cell shows it (Task\Excel\ExcelFormat)
    const fxShow = (v, code) => {
        if (null === v || undefined === v) {
            return '';
        }

        if ('number' !== typeof v) {
            return String(v);
        }

        const number = (x, digits) => {
            const [whole, decimals] = Math.abs(fxRound(x, digits)).toFixed(digits).split('.');
            const sign = fxRound(x, digits) < 0 ? '-' : '';

            return sign + whole.replace(/\B(?=(\d{3})+$)/g, '’') + (decimals ? '.' + decimals : '');
        };

        if (code.startsWith('u:')) {
            const [, unit, digits = '0'] = code.split(':');

            return number(v, +digits) + ' ' + unit;
        }

        switch (code) {
            case 'int': return number(v, 0);
            case 'd1': return number(v, 1);
            case 'd2': return number(v, 2);
            case 'd3': return number(v, 3);
            case 'd5': return number(v, 5);
            case 'chf': return 'CHF ' + number(v, 2);
            case 'pct0': return number(v * 100, 0) + ' %';
            case 'pct1': return number(v * 100, 1) + ' %';
            case 'pct2': return number(v * 100, 2) + ' %';
            case 'time': {
                const s = Math.round(v * 86400);
                const a = Math.abs(s);

                return (s < 0 ? '-' : '') + Math.floor(a / 3600) + ':' + String(Math.floor(a % 3600 / 60)).padStart(2, '0') + ':' + String(a % 60).padStart(2, '0');
            }
        }

        return String(parseFloat(fxRound(v, 4).toFixed(4)));
    };

    /* fx-engine:end */

    // A number with a custom number format, as Task\Excel\NumberFormat shows it (the server decides what is right); null: not readable
    const fmtApply = (code, number) => {
        const chars = [...code.trim()];
        const f = {prefix: '', suffix: '', int: 0, min: 0, max: 0, group: false};
        let state = 0;
        let digits = 0;

        if (!chars.length || '=' === chars[0] || chars.length > 60) {
            return null;
        }

        for (let i = 0; i < chars.length; i++) {
            const ch = chars[i];
            let text;

            if ('0' === ch || '#' === ch) {
                if (3 === state) {
                    return null;
                }

                state = Math.max(1, state);
                digits++;

                if (1 === state) {
                    f.int += '0' === ch ? 1 : 0;
                } else {
                    f.max++;
                    f.min = '0' === ch ? f.max : f.min;
                }

                continue;
            }

            if ('.' === ch) {
                if (state >= 2) {
                    return null;
                }

                state = 2;
                continue;
            }

            if ("'" === ch || '’' === ch || ',' === ch) {
                if (1 !== state || !['0', '#'].includes(chars[i + 1])) {
                    return null;
                }

                f.group = true;
                continue;
            }

            if ('"' === ch) {
                const end = chars.indexOf('"', i + 1);

                if (end < 0) {
                    return null;
                }

                text = chars.slice(i + 1, end).join('');
                i = end;
            } else if ('\\' === ch && i + 1 < chars.length) {
                text = chars[++i];
            } else if (' ' === ch || '-' === ch) {
                text = ch;
            } else {
                return null;
            }

            if (0 === state) {
                f.prefix += text;
            } else {
                state = 3;
                f.suffix += text;
            }
        }

        if (!digits) {
            return null;
        }

        const max = Math.min(f.max, 10);
        let [whole, decimals = ''] = (Math.floor(Math.abs(number) * 10 ** max + 0.5 + 1e-9) / 10 ** max).toFixed(max).split('.');
        decimals = decimals.slice(0, f.min) + decimals.slice(f.min).replace(/0+$/, '');
        whole = '0' === whole && !f.int ? '' : whole.padStart(f.int, '0');

        if (f.group) {
            whole = whole.replace(/\B(?=(\d{3})+$)/g, '’');
        }

        return (number < 0 ? '-' : '') + f.prefix + whole + (decimals ? '.' + decimals : '') + f.suffix;
    };

    // The table comes formatted from the server (a.sheet); cells that are asked for are yellow and carry the letter of their field
    function formulaHtml(t, ti) {
        const a = t.a;
        const letter = (i) => String.fromCharCode(97 + i) + ')';
        const width = Math.max(...a.sheet.map((row) => row.length));
        const head = `<tr><th></th>${Array.from({length: width}, (_, c) => `<th>${colName(c + 1)}</th>`).join('')}</tr>`;
        const body = a.sheet.map((row, ri) => `<tr><th>${ri + 1}</th>${row.map((cell, ci) => {
            const field = cell.k ?? cell.f;
            const cls = [undefined !== cell.k ? 'st-xk' : '', undefined !== cell.f ? 'st-xf' : '', cell.n ? 'st-xn' : '', cell.h ? 'st-xh' : ''].filter(Boolean).join(' ');

            // The value behind a given cell (v) is what formulas calculate with; a cell that is asked for shows the letter of its
            // field and, once something is typed, the result (st-xval)
            const value = undefined === cell.v ? '' : ('number' === typeof cell.v ? ` data-v="${cell.v}"` : ` data-sv="${esc(cell.v)}"`);
            let inner = esc(cell.t ?? '');

            if (undefined !== cell.k) {
                inner = `<span class="st-xlet">${letter(cell.k)}</span>` + (undefined !== cell.t ? `<span class="st-xval" data-plain="${esc(cell.t)}">${esc(cell.t)}</span>` : '<span class="st-xval"></span>');
            } else if (undefined !== cell.f) {
                inner = '<span class="st-xval"></span>';
            }

            return `<td${cls || undefined !== cell.t && undefined !== cell.k ? ` class="${cls}${undefined !== cell.t && undefined !== cell.k ? ' st-xhas' : ''}"` : ''} data-cell="${colName(ci + 1)}${ri + 1}"${undefined !== field ? ` data-f="${field}"` : ''}${value}>${inner}</td>`;
        }).join('')}</tr>`).join('');

        const fields = a.fields.map((f, i) => {
            const prompt = `<span class="st-tq"><b>${letter(i)}</b> ${esc(f.prompt)}</span>`;

            if ('choice' === f.kind) {
                return `<div class="st-trow st-frow st-fchoice" data-row="${i}">${prompt}<span class="st-choice" role="group">${f.options.map((o, n) => `<button type="button" class="st-opt" data-pick="${n}">${esc(o)}</button>`).join('')}</span><input type="hidden" data-k="${t.id}" data-col="${i}"></div>`;
            }

            const cells = f.cell + (f.fill ? ` ${tx('fxTo')} ${f.fill}` : '');

            // A custom number format instead of a formula: the cell shows the number with it while it is typed
            if ('format' === f.kind) {
                return `<div class="st-trow st-frow" data-row="${i}">${prompt}<span class="st-tin st-fx"><span class="st-fxcell">${cells}</span><input class="st-fxin st-fmtin" data-k="${t.id}" data-col="${i}" data-raw="${esc(String(f.raw))}" inputmode="text" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" placeholder="0.00" aria-label="${esc(tx('fmtLabel', cells))}">${['²', '³'].map((c) => `<button type="button" class="st-fxsup" data-ins="${c}" aria-label="${esc(tx('fmtInsert', c))}" title="${esc(tx('fmtInsert', c))}">x${c}</button>`).join('')}</span></div>`;
            }

            return `<div class="st-trow st-frow" data-row="${i}">${prompt}<span class="st-tin st-fx"><span class="st-fxcell">${cells}</span><input class="st-fxin" data-k="${t.id}" data-col="${i}" data-cell="${esc(f.cell)}"${f.fill ? ` data-fill="${esc(f.fill)}"` : ''} data-fmt="${esc(f.fmt ?? '')}" inputmode="text" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" placeholder="=" aria-label="${esc(tx('fxLabel', cells))}"${false === a.assist ? '' : ` role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="st-fxpop-${t.id}"`}></span></div>`;
        }).join('');

        // a.svg is generated by the server (sketch of the figure)
        return `<li class="st-task st-wide st-terms st-formula" data-task="${t.id}"${false === a.assist ? ' data-assist="0"' : ''}><span class="st-nr">${ti + 1}</span><div class="st-body"><span class="st-q">${t.q}</span>${a.svg ? `<div class="st-xfig-wrap">${a.svg}</div>` : ''}<div class="st-xlwrap"><table class="st-xl">${head}${body}</table></div><div class="st-tfields">${fields}</div>${false === a.assist ? '' : `<div class="st-fxpop" id="st-fxpop-${t.id}" hidden></div>`}</div></li>`;
    }

    // A click on a cell writes its name into the formula used last, dragging over cells (or Shift + click) a range
    // such as B2:B10; the cells of that formula are marked.
    // While a formula is typed: functions that fit, the arguments of the function and the cells it refers to.
    function mountFormulas(root) {
        root.querySelectorAll('.st-formula:not([data-fx])').forEach((li) => {
            li.dataset.fx = '1';
            const inputs = [...li.querySelectorAll('input.st-fxin')];
            let last = null;

            const mark = (inp) => li.querySelectorAll('td[data-f]').forEach((td) => td.classList.toggle('st-xon', !!inp && td.dataset.f === inp.dataset.col));

            // Help as in Excel (can be switched off for a test): list of functions, arguments, coloured references
            const pop = li.querySelector('.st-fxpop');
            let items = [];
            let active = 0;
            let moved = false;
            let word = null;
            let dismissed = false;

            const colour = (inp) => {
                li.querySelectorAll('td[class*="st-xr"]').forEach((td) => td.classList.remove('st-xr0', 'st-xr1', 'st-xr2', 'st-xr3', 'st-xr4'));

                if (pop && inp) {
                    fxRefs(inp.value).forEach((cells, i) => cells.forEach((cell) => li.querySelector(`td[data-cell="${cell}"]`)?.classList.add('st-xr' + (i % 5))));
                }
            };

            const close = (inp) => {
                items = [];

                if (pop) {
                    pop.hidden = true;
                    pop.innerHTML = '';
                    inp?.setAttribute('aria-expanded', 'false');
                    inp?.removeAttribute('aria-activedescendant');
                }
            };

            const place = (inp) => {
                const box = inp.closest('.st-fx').getBoundingClientRect();
                const body = pop.parentElement.getBoundingClientRect();
                pop.style.left = Math.max(0, box.left - body.left) + 'px';
                pop.style.top = (box.bottom - body.top + 4) + 'px';
                pop.style.maxWidth = Math.max(180, body.right - box.left) + 'px';
            };

            const renderList = (inp) => {
                pop.innerHTML = `<ul class="st-fxlist" role="listbox" aria-label="${esc(tx('fxFunctions'))}">${items.map((it, i) => `<li role="option" id="${pop.id}-${i}" data-i="${i}" aria-selected="${i === active}"${i === active ? ' class="st-on"' : ''}><span class="st-fxname">${esc(it.label)}</span><span class="st-fxdesc">${esc(FX[it.key][4][fxLang()])}</span></li>`).join('')}</ul>`;
                inp.setAttribute('aria-expanded', 'true');
                inp.setAttribute('aria-activedescendant', `${pop.id}-${active}`);
            };

            const update = (inp) => {
                colour(inp);

                if (!pop || inp.disabled || inp.readOnly) {
                    return;
                }

                const caret = inp.selectionStart ?? inp.value.length;
                const ctx = inp.selectionEnd === caret ? fxContext(inp.value, caret) : null;
                const found = ctx && ctx.word && !dismissed ? fxMatches(ctx.word) : [];

                if (found.length) {
                    items = found;
                    word = ctx.word;
                    active = Math.min(active, items.length - 1);
                    place(inp);
                    renderList(inp);
                    pop.hidden = false;
                } else if (ctx && ctx.call) {
                    close(inp);
                    place(inp);
                    pop.innerHTML = `<div class="st-fxhint" role="status">${fxSignature(ctx.call)}</div>`;
                    pop.hidden = false;
                } else {
                    close(inp);
                }
            };

            // Tab, Enter after the arrow keys or a tap: the name with its bracket replaces what was typed
            const accept = (inp, i) => {
                const it = items[i];
                const caret = inp.selectionStart ?? inp.value.length;
                const rest = inp.value.slice(caret);
                const text = it.label + ('(' === rest[0] ? '' : '(') + ('PI' === it.key && '(' !== rest[0] ? ')' : '');
                inp.value = inp.value.slice(0, caret - word.length) + text + rest;
                const at = caret - word.length + text.length;
                inp.setSelectionRange(at, at);
                active = 0;
                moved = false;
                inp.dispatchEvent(new Event('input', {bubbles: true}));
            };

            if (pop) {
                // Before the handlers of the fields (Enter moves to the next field there)
                li.addEventListener('keydown', (e) => {
                    const inp = e.target;

                    if (!inp.classList || !inp.classList.contains('st-fxin') || !items.length) {
                        return;
                    }

                    if ('ArrowDown' === e.key || 'ArrowUp' === e.key) {
                        active = (active + ('ArrowDown' === e.key ? 1 : items.length - 1)) % items.length;
                        moved = true;
                        renderList(inp);
                    } else if (('Tab' === e.key && !e.shiftKey) || ('Enter' === e.key && moved)) {
                        accept(inp, active);
                    } else if ('Escape' === e.key) {
                        dismissed = true;
                        close(inp);
                    } else {
                        return;
                    }

                    e.preventDefault();
                    e.stopPropagation();
                }, true);

                // Keep the focus in the formula
                pop.addEventListener('mousedown', (e) => e.preventDefault());
                pop.addEventListener('click', (e) => {
                    const item = e.target.closest('li[data-i]');

                    if (item && last) {
                        last.focus();
                        accept(last, +item.dataset.i);
                    }
                });
            }

            // Results as in Excel: every yellow cell shows what its formula gives, a formula that cannot be read shows an error.
            // Calculated in the browser from the given cells and the formulas typed so far. No solution is known here, so nothing
            // tells whether a result is right.
            const formulaInputs = inputs.filter((inp) => !inp.classList.contains('st-fmtin'));
            const given = {};
            let canShow = !!pop && formulaInputs.length > 0;

            li.querySelectorAll('td[data-cell]:not([data-f])').forEach((td) => {
                const v = undefined !== td.dataset.v ? +td.dataset.v : (td.dataset.sv ?? td.textContent);

                // A number without its value (tasks sent by an older server): no results rather than wrong ones
                if (undefined === td.dataset.v && td.classList.contains('st-xn')) {
                    canShow = false;
                }

                if ('' !== v) {
                    given[td.dataset.cell] = v;
                }
            });

            const FX_CELL_ERRORS = {div0: '#DIV/0!', fn: '#NAME?', word: '#NAME?', sqrt: '#ZAHL!', text: '#WERT!'};

            // The cells of a field: its cell and those it is filled down to, with the distance in rows
            const fieldCells = (inp) => {
                const from = fxRef(inp.dataset.cell);
                const to = inp.dataset.fill ? fxRef(inp.dataset.fill) : from;
                const out = [];

                for (let r = from[1]; r <= to[1]; r++) {
                    out.push([colName(from[0]) + r, r - from[1]]);
                }

                return out;
            };

            const showResults = () => {
                if (!canShow) {
                    return;
                }

                const cells = {...given};
                const fields = formulaInputs.map((inp) => {
                    const field = {inp, ast: null, error: null, cells: fieldCells(inp)};

                    if ('' !== inp.value.trim()) {
                        try {
                            field.ast = fxParse(inp.value);
                        } catch (e) {
                            if (!(e instanceof FxError)) {
                                throw e;
                            }

                            field.error = e;
                        }
                    }

                    if (field.ast) {
                        field.cells.forEach(([cell, dr]) => {
                            cells[cell] = {ast: field.ast, dr};
                        });
                    }

                    return field;
                });
                const sheet = fxSheet(cells);

                fields.forEach((field) => {
                    let problem = field.error;

                    field.cells.forEach(([cell, dr], i) => {
                        const td = li.querySelector(`td[data-cell="${cell}"]`);
                        let text = '';
                        let error = false;
                        let number = false;

                        if (field.error) {
                            text = 0 === i ? tx('fxSyntax') : '';
                            error = 0 === i;
                        } else if (field.ast) {
                            try {
                                const ref = fxRef(cell);
                                const v = sheet.get(ref[0], ref[1]);
                                text = fxShow(v, field.inp.dataset.fmt || '');
                                number = 'number' === typeof v;
                            } catch (e) {
                                if (!(e instanceof FxError)) {
                                    throw e;
                                }

                                text = FX_CELL_ERRORS[e.reason] || tx('fxSyntax');
                                error = true;
                                problem = problem || e;
                            }
                        }

                        if (td) {
                            td.querySelector('.st-xval').textContent = text;
                            td.classList.toggle('st-xhas', '' !== text);
                            td.classList.toggle('st-xerr', error);
                            td.classList.toggle('st-xn', number);
                        }
                    });

                    // Why the formula cannot be calculated (never whether its result is right)
                    const row = field.inp.closest('.st-frow');
                    let note = row.querySelector('.st-fxlive');

                    if (problem && !note) {
                        row.insertAdjacentHTML('beforeend', '<div class="st-fxlive st-note" role="status"></div>');
                        note = row.querySelector('.st-fxlive');
                    }

                    if (note) {
                        note.hidden = !problem;
                        note.innerHTML = problem ? noteText([problem.reason, ...problem.args.map((a) => String(a).replace(/\|/g, '/'))].join('|')) : '';
                    }
                });
            };

            // While typing only after a pause (an unfinished formula is not an error yet), at once when the field is left
            let resultTimer = 0;
            const showResultsSoon = (delay) => {
                clearTimeout(resultTimer);
                resultTimer = setTimeout(showResults, delay);
            };

            formulaInputs.forEach((inp) => {
                inp.addEventListener('input', () => showResultsSoon(900));
                inp.addEventListener('change', () => showResultsSoon(0));
                inp.addEventListener('blur', () => showResultsSoon(0));
            });
            // Saved answers are filled in before or right after the fields are mounted
            showResultsSoon(0);

            // Number formats: the yellow cell shows its number with the format typed so far
            const preview = (inp) => {
                const cell = li.querySelector(`td[data-f="${inp.dataset.col}"] .st-xval`);

                if (cell) {
                    const shown = '' === inp.value.trim() ? cell.dataset.plain : fmtApply(inp.value, +inp.dataset.raw);
                    cell.textContent = null === shown ? cell.dataset.plain : shown;
                    cell.closest('td').classList.toggle('st-xbad', null === shown);
                    cell.closest('td').title = null === shown ? tx('fmtBad') : '';
                }
            };

            // ² and ³ for cm² and cm³: inserted at the cursor (not on every keyboard)
            li.querySelectorAll('.st-fxsup').forEach((b) => {
                b.addEventListener('mousedown', (e) => e.preventDefault());
                b.addEventListener('click', () => {
                    const inp = b.parentElement.querySelector('input');

                    if (inp.disabled || inp.readOnly) {
                        return;
                    }

                    const focused = document.activeElement === inp;
                    const start = focused ? (inp.selectionStart ?? inp.value.length) : inp.value.length;
                    const end = focused ? (inp.selectionEnd ?? inp.value.length) : inp.value.length;
                    inp.value = inp.value.slice(0, start) + b.dataset.ins + inp.value.slice(end);
                    inp.focus();
                    inp.setSelectionRange(start + 1, start + 1);
                    inp.dispatchEvent(new Event('input', {bubbles: true}));
                });
            });

            inputs.filter((inp) => inp.classList.contains('st-fmtin')).forEach((inp) => {
                inp.addEventListener('input', () => preview(inp));
                // Saved answers are filled in before or right after the fields are mounted
                preview(inp);
                setTimeout(() => preview(inp), 0);
            });

            inputs.forEach((inp) => {
                inp.addEventListener('focus', () => {
                    last = inp;
                    mark(inp);
                    update(inp);
                });
                inp.addEventListener('blur', () => {
                    mark(null);
                    colour(null);
                    close(inp);
                });
                inp.addEventListener('input', () => {
                    dismissed = false;
                    active = 0;
                    moved = false;
                    update(inp);
                });
                // The cursor moved: another argument, or out of the name
                inp.addEventListener('keyup', (e) => {
                    if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) {
                        update(inp);
                    }
                });
                inp.addEventListener('click', () => update(inp));
            });

            // The field a cell goes into: the formula used last, for a yellow cell its own field if none was used yet
            const target = (td) => {
                const inp = undefined !== td.dataset.f && !last ? inputs.find((x) => x.dataset.col === td.dataset.f) : (last || inputs[0]);

                // Cells go into formulas, not into number formats
                return inp && !inp.disabled && !inp.readOnly && !inp.classList.contains('st-fmtin') ? inp : null;
            };

            // Text from `at` on, `len` characters long, is replaced; the cursor stands behind it
            const write = (inp, at, len, text) => {
                inp.value = inp.value.slice(0, at) + text + inp.value.slice(at + len);
                inp.focus();
                inp.setSelectionRange(at + text.length, at + text.length);
                inp.dispatchEvent(new Event('input', {bubbles: true}));

                return {inp, at, text};
            };

            // A new reference at the cursor (a selection is replaced); an empty field gets its =
            const insert = (inp, text) => {
                if ('' === inp.value) {
                    inp.value = '=';
                }

                const focused = document.activeElement === inp;
                const start = focused ? (inp.selectionStart ?? inp.value.length) : inp.value.length;
                const end = focused ? (inp.selectionEnd ?? inp.value.length) : inp.value.length;

                return write(inp, start, end - start, text);
            };

            // B10 and B2 give B2:B10, a cell with itself stays a cell
            const span = (from, to) => {
                const split = (cell) => {
                    const m = /^([A-Z]+)(\d+)$/.exec(cell);

                    return [[...m[1]].reduce((n, c) => n * 26 + c.charCodeAt(0) - 64, 0), +m[2]];
                };
                const [c1, r1] = split(from);
                const [c2, r2] = split(to);
                const first = colName(Math.min(c1, c2)) + Math.min(r1, r2);
                const second = colName(Math.max(c1, c2)) + Math.max(r1, r2);

                return first === second ? first : `${first}:${second}`;
            };

            // What was inserted last: dragging and Shift + click turn it into a range, as long as it still stands there
            let put = null;
            let anchor = null;
            let dragging = false;
            let byPointer = false;
            const stands = (inp) => put && put.inp === inp && inp.value.substr(put.at, put.text.length) === put.text;

            const extend = (td) => {
                if (stands(put.inp)) {
                    const text = span(anchor, td.dataset.cell);

                    if (text !== put.text) {
                        put = write(put.inp, put.at, put.text.length, text);
                    }
                }
            };

            const table = li.querySelector('.st-xl');

            const move = (e) => {
                const td = document.elementFromPoint(e.clientX, e.clientY)?.closest('td[data-cell]');

                if (dragging && td && table.contains(td)) {
                    extend(td);
                }
            };

            const drop = () => {
                dragging = false;
                document.removeEventListener('pointermove', move);
                document.removeEventListener('pointerup', drop);
                document.removeEventListener('pointercancel', drop);
            };

            li.querySelectorAll('td[data-cell]').forEach((td) => {
                // Keep the focus (and the cursor position) in the formula
                td.addEventListener('mousedown', (e) => e.preventDefault());

                // Mouse and pen: the cell is inserted when the button goes down, dragging makes a range of it.
                // A finger scrolls the table, there a tap inserts the cell (click).
                td.addEventListener('pointerdown', (e) => {
                    byPointer = false;

                    if ('touch' === e.pointerType || 0 !== e.button) {
                        return;
                    }

                    const inp = target(td);
                    byPointer = true;

                    if (!inp) {
                        return;
                    }

                    // Shift + click: only right after the cell was inserted, not after typing on
                    if (e.shiftKey && anchor && stands(inp) && (document.activeElement !== inp || inp.selectionStart === put.at + put.text.length)) {
                        extend(td);

                        return;
                    }

                    anchor = td.dataset.cell;
                    put = insert(inp, anchor);
                    dragging = true;
                    document.addEventListener('pointermove', move);
                    document.addEventListener('pointerup', drop);
                    document.addEventListener('pointercancel', drop);
                });

                td.addEventListener('click', () => {
                    const inp = target(td);

                    if (byPointer || !inp) {
                        byPointer = false;

                        return;
                    }

                    anchor = td.dataset.cell;
                    put = insert(inp, anchor);
                });
            });
        });
    }

    /* ---------- Powers of ten: boxes in rows ("cloze") and cards to order ("sort") ---------- */

    // Rows of text parts (generated by the server), boxes (also in the exponent) and «<, >, =» choices
    function clozeHtml(t, ti) {
        const parts = (row) => row.map((p) => {
            if (undefined !== p.t) {
                return p.t;
            }

            if (p.frac) {
                return `<span class="fr"><span class="nu">${parts(p.frac[0])}</span><span class="de">${parts(p.frac[1])}</span></span>`;
            }

            if (undefined !== p.cmp) {
                return `<span class="st-cbox st-cmpbox"><span class="st-cmp" role="group" aria-label="${tx('cmp_pick')}">${['<', '>', '='].map((c) => `<button type="button" class="st-opt" data-cmp="${esc(c)}" aria-pressed="false">${esc(c)}</button>`).join('')}</span><input type="hidden" data-k="${t.id}" data-col="${p.cmp}"></span>`;
            }

            const box = `<span class="st-cbox"><input class="st-cin st-cin-${esc(p.w)}" data-k="${t.id}" data-col="${p.in}" inputmode="${p.sup ? 'text' : 'decimal'}" autocomplete="off" autocapitalize="off" spellcheck="false" aria-label="${p.sup ? tx('exponent') : tx('result')}"></span>`;

            return p.sup ? `<sup class="st-csup">${box}</sup>` : box;
        }).join('');

        return `<li class="st-task st-wide st-cloze" data-task="${t.id}"><span class="st-nr">${ti + 1}</span><div class="st-body"><span class="st-q">${t.q}</span><div class="st-crows">${a2rows(t.a.items, parts)}</div></div></li>`;
    }

    const a2rows = (items, parts) => items.map((row) => `<div class="st-crow">${parts(row)}</div>`).join('');

    // Cards (generated by the server) in a column: drag them or move them with the arrows
    function sortHtml(t, ti) {
        const a = t.a;
        const cards = a.cards.map((c, k) => `<li class="st-scard" data-idx="${k}"><span class="st-grip" aria-hidden="true">⠿</span><span class="st-sval">${c}</span><span class="st-mv"><button type="button" class="st-mvbtn" data-mv="-1" aria-label="${tx('sort_up')}">▲</button><button type="button" class="st-mvbtn" data-mv="1" aria-label="${tx('sort_down')}">▼</button></span></li>`).join('');
        const first = 'desc' === a.dir ? 'sort_desc' : 'sort_asc';
        const last = 'desc' === a.dir ? 'sort_asc' : 'sort_desc';

        return `<li class="st-task st-wide st-sort" data-task="${t.id}"><span class="st-nr">${ti + 1}</span><div class="st-body"><span class="st-q">${t.q}</span><div class="st-sortbox"><div class="st-send">${tx('sort_top', tx(first))}</div><ol class="st-scards st-scards-${'desc' === a.dir ? 'desc' : 'asc'}">${cards}</ol><div class="st-send">${tx('sort_bottom', tx(last))}</div></div><input type="hidden" data-k="${t.id}" data-json="1"></div></li>`;
    }

    function mountPower(root) {
        root.querySelectorAll('.st-cloze:not([data-mounted])').forEach((li) => {
            li.dataset.mounted = '1';

            li.querySelectorAll('.st-cmpbox').forEach((box) => {
                const inp = box.querySelector('input[type="hidden"]');
                const mark = () => box.querySelectorAll('[data-cmp]').forEach((b) => {
                    b.classList.toggle('on', b.dataset.cmp === inp.value);
                    b.setAttribute('aria-pressed', String(b.dataset.cmp === inp.value));
                });
                box.querySelectorAll('[data-cmp]').forEach((b) => b.addEventListener('click', () => {
                    if (inp.disabled) {
                        return;
                    }

                    inp.value = b.dataset.cmp;
                    mark();
                    inp.dispatchEvent(new Event('input', {bubbles: true}));
                }));
                mark();
            });
        });

        root.querySelectorAll('.st-sort:not([data-mounted])').forEach((li) => {
            li.dataset.mounted = '1';
            const list = li.querySelector('.st-scards');
            const inp = li.querySelector('input[data-json]');
            const cards = () => [...list.children];

            // Saved order back on the screen
            try {
                const order = JSON.parse(inp.value || 'null');

                if (Array.isArray(order) && order.length === cards().length) {
                    order.forEach((k) => {
                        const c = list.querySelector(`[data-idx="${+k}"]`);

                        if (c) {
                            list.appendChild(c);
                        }
                    });
                }
            } catch (e) {
                inp.value = '';
            }

            const commit = () => {
                inp.value = JSON.stringify(cards().map((c) => +c.dataset.idx));
                inp.dispatchEvent(new Event('input', {bubbles: true}));
            };

            // Arrows: one place up or down
            list.addEventListener('click', (e) => {
                const b = e.target.closest('[data-mv]');

                if (!b || inp.disabled) {
                    return;
                }

                const card = b.closest('.st-scard');
                const all = cards();
                const i = all.indexOf(card);
                const j = i + +b.dataset.mv;

                if (j < 0 || j >= all.length) {
                    return;
                }

                if (j < i) {
                    list.insertBefore(card, all[j]);
                } else {
                    list.insertBefore(card, all[j].nextSibling);
                }

                commit();
                card.querySelector(`[data-mv="${b.dataset.mv}"]`)?.focus();
            });

            // Dragging with mouse, pen or finger (with the finger only on the grip, so the page still scrolls)
            let drag = null;

            list.addEventListener('pointerdown', (e) => {
                const card = e.target.closest('.st-scard');

                if (!card || inp.disabled || e.target.closest('button') || ('touch' === e.pointerType && !e.target.closest('.st-grip')) || 0 !== e.button) {
                    return;
                }

                e.preventDefault();
                drag = {card, id: e.pointerId, y: e.clientY, top: card.getBoundingClientRect().top, moved: false};
                card.setPointerCapture(e.pointerId);
                card.classList.add('st-dragging');
            });

            list.addEventListener('pointermove', (e) => {
                if (!drag || e.pointerId !== drag.id) {
                    return;
                }

                const card = drag.card;
                const mid = (el) => {
                    const r = el.getBoundingClientRect();

                    return r.top + r.height / 2;
                };
                // Where the card should be: under the pointer
                const want = drag.top + e.clientY - drag.y + card.offsetHeight / 2;
                card.style.transform = '';

                // Past the middle of a neighbour: swap places (several at once when dragged fast)
                for (let guard = 0; guard < 20; ++guard) {
                    const next = card.nextElementSibling;
                    const prev = card.previousElementSibling;

                    if (next && want > mid(next)) {
                        list.insertBefore(next, card);
                    } else if (prev && want < mid(prev)) {
                        list.insertBefore(card, prev);
                    } else {
                        break;
                    }

                    drag.moved = true;
                }

                card.style.transform = `translateY(${want - mid(card)}px)`;
            });

            const end = (e) => {
                if (!drag || e.pointerId !== drag.id) {
                    return;
                }

                drag.card.classList.remove('st-dragging');
                drag.card.style.transform = '';

                if (drag.moved) {
                    commit();
                }

                drag = null;
            };
            list.addEventListener('pointerup', end);
            list.addEventListener('pointercancel', end);
        });
    }

    function mountTerms(root) {
        root.querySelectorAll('.st-terms:not([data-mounted])').forEach((li) => {
            li.dataset.mounted = '1';
            let last = null;

            // Preview of the typed term
            li.querySelectorAll('input.st-term').forEach((inp) => {
                const prev = inp.closest('.st-trow').querySelector('.st-prev');
                const show = () => {
                    prev.innerHTML = inp.value.trim() ? '= ' + fmtTerm(inp.value) : '';
                };
                inp.addEventListener('input', show);
                inp.addEventListener('focus', () => {
                    last = inp;
                });
                show();
            });

            // Keys for powers and brackets: into the field used last
            li.querySelectorAll('[data-key]').forEach((b) => {
                b.addEventListener('mousedown', (e) => e.preventDefault());
                b.addEventListener('click', () => {
                    const inp = last || li.querySelector('input.st-term');

                    if (!inp || inp.disabled) {
                        return;
                    }

                    const start = inp.selectionStart ?? inp.value.length;
                    const end = inp.selectionEnd ?? inp.value.length;
                    inp.value = inp.value.slice(0, start) + b.dataset.key + inp.value.slice(end);
                    inp.focus();
                    inp.setSelectionRange(start + 1, start + 1);
                    inp.dispatchEvent(new Event('input', {bubbles: true}));
                });
            });

            // Summenterm / Produktterm
            li.querySelectorAll('.st-choice').forEach((group) => {
                const inp = group.parentNode.querySelector('input[type="hidden"]');
                const mark = () => group.querySelectorAll('[data-pick]').forEach((b) => {
                    b.classList.toggle('on', b.dataset.pick === inp.value);
                    b.setAttribute('aria-pressed', String(b.dataset.pick === inp.value));
                });
                group.querySelectorAll('[data-pick]').forEach((b) => b.addEventListener('click', () => {
                    if (inp.disabled) {
                        return;
                    }

                    inp.value = b.dataset.pick;
                    mark();
                    inp.dispatchEvent(new Event('input', {bubbles: true}));
                }));
                mark();
            });

            // Multiplication cross: the left headers show what is typed above
            li.querySelectorAll('[data-mirror]').forEach((td) => {
                const src = li.querySelector(`input[data-col="${td.dataset.mirror}"]`);
                const show = () => {
                    td.textContent = src.value;
                };
                src.addEventListener('input', show);
                show();
            });
        });
    }

    function mountBoards(root) {
        mountTerms(root);
        mountFormulas(root);
        mountPower(root);
        root.querySelectorAll('.st-board:not([data-mounted])').forEach((el) => {
            el.dataset.mounted = '1';
            el.stBoard = el.classList.contains('st-symboard') ? createSymBoard(el) : (el.classList.contains('st-ggb') ? createGgbBoard(el) : createBoard(el));
        });
    }

    /* ---------- Symmetry card: draw axes (two clicks, then drag to move or turn) and the centre Z ---------- */

    function createSymBoard(el) {
        const d = JSON.parse(el.dataset.draw);
        const N = d.grid[0];
        const S = 40;
        const P = 14;
        const X = (x) => +(P + x * S).toFixed(1);
        const Y = (y) => +(P + (N - y) * S).toFixed(1);
        const svg = el.querySelector('.st-symsvg');
        const input = el.querySelector('input[data-sym]');
        const modeBtns = [...el.querySelectorAll('[data-sym-mode]')];
        const noneBtn = el.querySelector('[data-sym-none]');
        const undoBtn = el.querySelector('[data-sym-undo]');
        const clearBtn = el.querySelector('[data-clear]');
        const saved = parseSym(input.value);
        let z = parsePoints(input.value, 1)[0];
        // Every axis as its two grips [ax, ay, bx, by]; saved as point and direction
        let axes = [];
        let none = saved.none;
        let mode = 'axis';
        let start = null;
        let hover = null;
        let result = null;
        // Axis being dragged: {id, i, part: 'a' | 'b' | 'line', from, cx, cy, base, moved}
        let drag = null;
        let skipClick = false;
        const history = [];
        const r3 = (v) => +v.toFixed(3);

        svg.setAttribute('viewBox', `0 0 ${N * S + 2 * P} ${N * S + 2 * P}`);

        // Pointer position in card units (y up)
        const at = (e) => {
            const r = svg.getBoundingClientRect();
            const k = (N * S + 2 * P) / r.width;

            return [((e.clientX - r.left) * k - P) / S, N - ((e.clientY - r.top) * k - P) / S];
        };

        // The line through p with direction u, cut to the card
        const across = (p, u) => {
            let t0 = -1e9;
            let t1 = 1e9;

            for (const k of [0, 1]) {
                if (Math.abs(u[k]) < 1e-9) {
                    if (p[k] < 0 || p[k] > N) {
                        return null;
                    }
                } else {
                    const a = (0 - p[k]) / u[k];
                    const b = (N - p[k]) / u[k];
                    t0 = Math.max(t0, Math.min(a, b));
                    t1 = Math.min(t1, Math.max(a, b));
                }
            }

            return t0 < t1 ? [[p[0] + t0 * u[0], p[1] + t0 * u[1]], [p[0] + t1 * u[0], p[1] + t1 * u[1]]] : null;
        };

        const line = (p, u, attr) => {
            const seg = across(p, u);

            return seg ? `<line x1="${X(seg[0][0])}" y1="${Y(seg[0][1])}" x2="${X(seg[1][0])}" y2="${Y(seg[1][1])}" ${attr}/>` : '';
        };

        // The grips of an axis: kept where they are, or set anew if they left the card or are too close
        const fit = (l) => {
            const m = 0.4;
            const inside = [l[0], l[1], l[2], l[3]].every((v) => v >= m && v <= N - m);

            if (inside && Math.hypot(l[2] - l[0], l[3] - l[1]) >= 1.5) {
                return l;
            }

            const seg = across([l[0], l[1]], [l[2] - l[0], l[3] - l[1]]);

            if (!seg) {
                return l;
            }

            const [a, b] = seg;

            return [a[0] + (b[0] - a[0]) / 4, a[1] + (b[1] - a[1]) / 4, a[0] + (b[0] - a[0]) * 3 / 4, a[1] + (b[1] - a[1]) * 3 / 4];
        };

        // Saved form of an axis: a point and the unit direction [x, y, dx, dy]
        const toLine = (l) => {
            const len = Math.hypot(l[2] - l[0], l[3] - l[1]) || 1;

            return [+l[0].toFixed(4), +l[1].toFixed(4), +((l[2] - l[0]) / len).toFixed(6), +((l[3] - l[1]) / len).toFixed(6)];
        };

        axes = saved.axes.filter((l) => across([l[0], l[1]], [l[2], l[3]])).map((l) => fit([l[0], l[1], l[0] + l[2], l[1] + l[3]]));

        // The axis under the pointer: a grip (turn) before the line (move), the newest axis first
        const hit = (p, tol) => {
            for (let i = axes.length - 1; i >= 0; i--) {
                const l = axes[i];

                if (Math.hypot(p[0] - l[0], p[1] - l[1]) <= tol * 1.5) {
                    return {i, part: 'a'};
                }

                if (Math.hypot(p[0] - l[2], p[1] - l[3]) <= tol * 1.5) {
                    return {i, part: 'b'};
                }
            }

            for (let i = axes.length - 1; i >= 0; i--) {
                const l = axes[i];
                const len = Math.hypot(l[2] - l[0], l[3] - l[1]) || 1;

                if (Math.abs((p[0] - l[0]) * (l[3] - l[1]) - (p[1] - l[1]) * (l[2] - l[0])) / len <= tol) {
                    return {i, part: 'line'};
                }
            }

            return null;
        };

        const tolerance = (e) => 'mouse' === e.pointerType ? 0.22 : 0.4;
        const canDrag = () => !result && 'axis' === mode && !start;

        const save = () => {
            input.value = JSON.stringify([z, [], axes.map(toLine), none]);
            input.dispatchEvent(new Event('input', {bubbles: true}));
        };

        // Every change can be undone
        const change = (fn) => {
            history.push(JSON.stringify([z, axes, none]));
            fn();
            start = null;
            save();
            render();
        };

        const render = () => {
            const ok = '#1a7f43';
            const bad = '#c42b2b';
            let s = `<rect x="${P}" y="${P}" width="${N * S}" height="${N * S}" fill="#fff" stroke="#333" stroke-width="1.5"/>`;

            d.shapes.forEach((sh) => {
                s += `<polygon points="${sh.p.map((q) => `${X(q[0])},${Y(q[1])}`).join(' ')}" fill="${sh.f ? '#bdbdbd' : '#fff'}" stroke="#333" stroke-width="1.4" stroke-linejoin="round"/>`;
            });

            if (result) {
                result.sym.axes.forEach(([p, u]) => {
                    s += line(p, u, `stroke="${ok}" stroke-width="2.5" stroke-dasharray="9 6"`);
                });

                if (result.sym.center) {
                    s += `<circle cx="${X(result.sym.center[0])}" cy="${Y(result.sym.center[1])}" r="9" fill="none" stroke="${ok}" stroke-width="2.5"/>`;
                }
            }

            const col = result ? (result.correct[0] ? ok : bad) : '#1d3f8f';
            axes.forEach((l, i) => {
                s += line([l[0], l[1]], [l[2] - l[0], l[3] - l[1]], `stroke="${col}" stroke-width="${drag && drag.moved && drag.i === i ? 3.5 : 2.5}" stroke-linecap="round"`);
            });

            // Grips: drag one to turn the axis around the other, drag the line to move it
            if (canDrag()) {
                axes.forEach((l) => {
                    [[l[0], l[1]], [l[2], l[3]]].forEach((g) => {
                        if (g[0] >= 0 && g[0] <= N && g[1] >= 0 && g[1] <= N) {
                            s += `<circle class="st-symgrip" cx="${X(g[0])}" cy="${Y(g[1])}" r="5.5" fill="#fff" stroke="${col}" stroke-width="2"/>`;
                        }
                    });
                });
            } else {
                svg.style.cursor = '';
            }

            if (start && !result) {
                if (hover && Math.hypot(hover[0] - start[0], hover[1] - start[1]) > 0.05) {
                    const len = Math.hypot(hover[0] - start[0], hover[1] - start[1]);
                    s += line(start, [(hover[0] - start[0]) / len, (hover[1] - start[1]) / len], 'stroke="#1d3f8f" stroke-width="2" stroke-dasharray="6 5" opacity=".7"');
                }

                s += `<circle cx="${X(start[0])}" cy="${Y(start[1])}" r="5" fill="#1d3f8f"/>`;
            }

            if (z) {
                const c = result ? (result.correct[1] ? ok : bad) : '#e08a1e';
                s += `<circle cx="${X(z[0])}" cy="${Y(z[1])}" r="6" fill="${c}" stroke="#fff" stroke-width="2"/><text x="${X(z[0]) + 10}" y="${Y(z[1]) - 9}" font-size="17" font-weight="700" fill="${c}">Z</text>`;
            }

            svg.innerHTML = s;
            modeBtns.forEach((b) => {
                b.classList.toggle('on', b.dataset.symMode === mode && !result);
                b.setAttribute('aria-pressed', String(b.dataset.symMode === mode));
                b.disabled = !!result;
            });
            noneBtn.classList.toggle('set', none);
            noneBtn.setAttribute('aria-pressed', String(none));
            [noneBtn, undoBtn, clearBtn].forEach((b) => {
                b.disabled = !!result;
            });
            undoBtn.hidden = !history.length || !!result;
        };

        svg.addEventListener('pointerdown', (e) => {
            skipClick = false;

            if (!canDrag() || drag || ('mouse' === e.pointerType && 0 !== e.button)) {
                return;
            }

            const p = at(e);
            const h = hit(p, tolerance(e));

            if (!h) {
                return;
            }

            drag = {id: e.pointerId, i: h.i, part: h.part, from: p, cx: e.clientX, cy: e.clientY, base: axes[h.i].slice(), moved: false};

            try {
                svg.setPointerCapture(e.pointerId);
            } catch (err) {
                // Without capture the drag ends at the edge of the card
            }
        });

        // A finger on an axis drags it and does not scroll the page
        svg.addEventListener('touchstart', (e) => {
            if (drag) {
                e.preventDefault();
            }
        }, {passive: false});

        svg.addEventListener('pointermove', (e) => {
            if (drag && e.pointerId === drag.id) {
                // A small movement is still a click: it sets a point of a new axis
                if (!drag.moved) {
                    if (Math.hypot(e.clientX - drag.cx, e.clientY - drag.cy) < 5) {
                        return;
                    }

                    drag.moved = true;
                    history.push(JSON.stringify([z, axes, none]));
                    svg.style.cursor = 'grabbing';
                }

                const p = at(e);
                const b = drag.base;
                let next = null;

                if ('line' === drag.part) {
                    // Move: both grips by the same vector, the axis stays on the card
                    const dx = p[0] - drag.from[0];
                    const dy = p[1] - drag.from[1];
                    const seg = across([b[0] + dx, b[1] + dy], [b[2] - b[0], b[3] - b[1]]);

                    if (seg && Math.hypot(seg[1][0] - seg[0][0], seg[1][1] - seg[0][1]) >= 1.5) {
                        next = [b[0] + dx, b[1] + dy, b[2] + dx, b[3] + dy];
                    }
                } else {
                    // Turn: the grip follows the pointer, the other grip stays
                    const g = [Math.min(N, Math.max(0, p[0])), Math.min(N, Math.max(0, p[1]))];
                    const o = 'a' === drag.part ? [b[2], b[3]] : [b[0], b[1]];

                    if (Math.hypot(g[0] - o[0], g[1] - o[1]) >= 0.5) {
                        next = 'a' === drag.part ? [g[0], g[1], o[0], o[1]] : [o[0], o[1], g[0], g[1]];
                    }
                }

                if (next) {
                    axes = axes.map((l, i) => i === drag.i ? next : l);
                    render();
                }

                return;
            }

            if (start && !result) {
                hover = at(e);
                render();
            } else if (canDrag() && 'mouse' === e.pointerType) {
                const h = hit(at(e), tolerance(e));
                svg.style.cursor = h ? ('line' === h.part ? 'move' : 'grab') : '';
            }
        });

        svg.addEventListener('pointerup', (e) => {
            if (!drag || e.pointerId !== drag.id) {
                return;
            }

            const moved = drag.moved;
            const i = drag.i;
            drag = null;
            // The click that follows is already handled here
            skipClick = true;

            if (!moved) {
                tap(at(e));

                return;
            }

            axes = axes.map((l, k) => k === i ? fit(l) : l);
            svg.style.cursor = '';
            save();
            render();
        });

        svg.addEventListener('pointercancel', (e) => {
            if (!drag || e.pointerId !== drag.id) {
                return;
            }

            if (drag.moved) {
                [z, axes, none] = JSON.parse(history.pop());
            }

            drag = null;
            render();
        });

        svg.addEventListener('click', (e) => {
            if (skipClick) {
                skipClick = false;

                return;
            }

            tap(at(e));
        });

        // A click or tap on the card: the centre Z or a point of a new axis
        const tap = (p) => {
            if (result) {
                return;
            }

            if (p[0] < -0.2 || p[0] > N + 0.2 || p[1] < -0.2 || p[1] > N + 0.2) {
                return;
            }

            if ('z' === mode) {
                change(() => {
                    z = [r3(p[0]), r3(p[1])];
                    none = false;
                });

                return;
            }

            // First click: a point of the axis; second click: the axis through both points
            if (!start) {
                start = p;
                hover = p;
                render();

                return;
            }

            const len = Math.hypot(p[0] - start[0], p[1] - start[1]);

            if (len < 0.3) {
                start = null;
                render();

                return;
            }

            const a = start;
            change(() => {
                axes = [...axes, fit([a[0], a[1], p[0], p[1]])].slice(0, 8);
                none = false;
            });
        };

        modeBtns.forEach((b) => b.addEventListener('click', () => {
            mode = b.dataset.symMode;
            start = null;
            render();
        }));

        noneBtn.addEventListener('click', () => change(() => {
            none = !none;

            if (none) {
                z = null;
                axes = [];
            }
        }));

        undoBtn.addEventListener('click', () => {
            if (!history.length || result) {
                return;
            }

            [z, axes, none] = JSON.parse(history.pop());
            start = null;
            save();
            render();
        });

        clearBtn.addEventListener('click', () => change(() => {
            z = null;
            axes = [];
            none = false;
        }));

        render();

        return {
            showResult(img, correct, sym) {
                result = {correct, sym: sym || {axes: [], center: null}};
                el.classList.add('st-board-done');
                render();
            },
        };
    }

    function createBoard(el) {
        const d = JSON.parse(el.dataset.draw);
        const [W, H] = d.grid;
        const S = 30;
        const P = 20;
        // One square is 5 mm, as on squared paper: the scales of the Geodreieck match the squares
        const MM = S / 5;
        const X = (x) => P + x * S;
        const Y = (y) => P + (H - y) * S;
        const svg = el.querySelector('svg.st-svg');
        const input = el.querySelector('input[data-pts]');
        const chips = [...el.querySelectorAll('[data-chip]')];
        const n = d.n;
        let pts = parsePoints(input.value, n);
        let active = Math.max(0, pts.findIndex((p) => !p));
        let chosen = false;
        let result = null;
        let hover = null;
        // Geodreieck: position of the zero point (board pixels) and rotation in degrees
        let geo = null;
        let geoDrag = null;
        let suppressClick = false;
        const box = [P, P, P + W * S, P + H * S];

        const geoMarkup = hasGeo(d) ? geoTriangle(MM) : '';

        svg.setAttribute('viewBox', `0 0 ${W * S + 2 * P} ${H * S + 2 * P}`);

        const poly = (list, cls) => {
            const xy = list.map((p) => `${X(p[0])},${Y(p[1])}`).join(' ');

            return list.length > 2 ? `<polygon class="${cls}" points="${xy}"/>` : `<polyline class="${cls}" points="${xy}"/>`;
        };

        // Vertex labels sit outside the figure, away from its centre
        const labels = (list, suffix, cls) => {
            const cx = list.reduce((s, p) => s + p[0], 0) / list.length;
            const cy = list.reduce((s, p) => s + p[1], 0) / list.length;

            return list.map((p, i) => {
                if (!p) {
                    return '';
                }

                let dx = p[0] - cx;
                let dy = p[1] - cy;
                const len = Math.hypot(dx, dy) || 1;
                dx /= len;
                dy /= len;

                return `<text class="${cls}" x="${X(p[0]) + dx * 13}" y="${Y(p[1]) - dy * 13 + 5}" text-anchor="middle">${LETTERS[i]}${suffix}</text>`;
            }).join('');
        };

        function render() {
            let g = '<defs><marker id="st-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 0L10 5L0 10z" class="st-arrowhead"/></marker></defs>';

            for (let x = 0; x <= W; ++x) {
                g += `<line class="st-gl" x1="${X(x)}" y1="${Y(0)}" x2="${X(x)}" y2="${Y(H)}"/>`;
            }

            for (let y = 0; y <= H; ++y) {
                g += `<line class="st-gl" x1="${X(0)}" y1="${Y(y)}" x2="${X(W)}" y2="${Y(y)}"/>`;
            }

            let axisLabel = '';

            if (d.seg) {
                const [a, b] = d.seg;
                g += `<line class="st-axis" x1="${X(a[0])}" y1="${Y(a[1])}" x2="${X(b[0])}" y2="${Y(b[1])}"/>`;
                // The name «s» where the axis is farthest from the figure, drawn above the figure
                const t = axisLabelT(a, b, d.pts);
                const lx = a[0] + (b[0] - a[0]) * t;
                const ly = a[1] + (b[1] - a[1]) * t;
                axisLabel = `<text class="st-mark st-halo" x="${X(lx) + 9}" y="${Y(ly) - 6}">s</text>`;
            }

            if (d.vec && d.vecStart) {
                const [sx, sy] = d.vecStart;
                const ex = sx + d.vec[0];
                const ey = sy + d.vec[1];
                g += `<line class="st-vec" x1="${X(sx)}" y1="${Y(sy)}" x2="${X(ex)}" y2="${Y(ey)}" marker-end="url(#st-arrow)"/>`;
                g += `<text class="st-mark" x="${(X(sx) + X(ex)) / 2 + 8}" y="${(Y(sy) + Y(ey)) / 2 - 8}">v</text>`;
            }

            if (d.center) {
                const [zx, zy] = d.center;

                // Small arc arrow: direction of the rotation (counterclockwise)
                if (d.ang) {
                    const r = 17;
                    const a0 = 20 * Math.PI / 180;
                    const a1 = (20 + d.ang) * Math.PI / 180;
                    g += `<path class="st-turn" d="M${X(zx) + r * Math.cos(a0)} ${Y(zy) - r * Math.sin(a0)} A${r} ${r} 0 ${d.ang > 180 ? 1 : 0} 0 ${X(zx) + r * Math.cos(a1)} ${Y(zy) - r * Math.sin(a1)}" marker-end="url(#st-arrow)"/>`;
                }

                g += `<circle class="st-z" cx="${X(zx)}" cy="${Y(zy)}" r="4.5"/><text class="st-mark" x="${X(zx) + 8}" y="${Y(zy) + 17}">Z</text>`;
            }

            g += poly(d.pts, 'st-fig') + d.pts.map((p) => `<circle class="st-figpt" cx="${X(p[0])}" cy="${Y(p[1])}" r="3.5"/>`).join('') + labels(d.pts, '', 'st-figlbl') + axisLabel;

            if (result) {
                g += poly(result.img, 'st-ghost');
            }

            if (pts.every(Boolean)) {
                g += poly(pts, 'st-img');
            }

            g += pts.map((p, i) => {
                if (!p) {
                    return '';
                }

                const cls = result ? (result.correct[i] ? ' ok' : ' bad') : (i === active && chosen ? ' on' : '');

                return `<circle class="st-imgpt${cls}" cx="${X(p[0])}" cy="${Y(p[1])}" r="6"/>`;
            }).join('');

            if (pts.some(Boolean)) {
                const ref = pts.map((p, i) => p || d.pts[i]);
                const cx = ref.reduce((s, p) => s + p[0], 0) / n;
                const cy = ref.reduce((s, p) => s + p[1], 0) / n;
                g += pts.map((p, i) => {
                    if (!p) {
                        return '';
                    }

                    let dx = p[0] - cx;
                    let dy = p[1] - cy;
                    const len = Math.hypot(dx, dy) || 1;

                    return `<text class="st-imglbl" x="${X(p[0]) + dx / len * 15}" y="${Y(p[1]) - dy / len * 15 + 5}" text-anchor="middle">${LETTERS[i]}${PRIME}</text>`;
                }).join('');
            }

            g += '<circle class="st-hover" r="7" cx="-50" cy="-50"/>';

            if (geo) {
                g += `<g class="st-gdt" transform="${geoTransform()}">${geoMarkup}</g>`;
            }

            svg.innerHTML = g;
            hover = svg.querySelector('.st-hover');

            chips.forEach((c, i) => {
                c.classList.toggle('on', i === active && !result && (!pts[i] || chosen));
                c.classList.toggle('set', !!pts[i]);
                c.setAttribute('aria-pressed', String(i === active));
            });
        }

        const gridPoint = (e) => {
            const m = svg.getScreenCTM();

            if (!m) {
                return null;
            }

            const pt = new DOMPoint(e.clientX, e.clientY).matrixTransform(m.inverse());
            const x = Math.round((pt.x - P) / S);
            const y = H - Math.round((pt.y - P) / S);

            return x < 0 || x > W || y < 0 || y > H ? null : [x, y];
        };

        const toSvg = (e) => {
            const m = svg.getScreenCTM();

            return m ? new DOMPoint(e.clientX, e.clientY).matrixTransform(m.inverse()) : null;
        };

        const geoTransform = () => `translate(${geo.x.toFixed(2)} ${geo.y.toFixed(2)}) rotate(${geo.a.toFixed(2)})`;

        const updateGeo = () => svg.querySelector('.st-gdt')?.setAttribute('transform', geoTransform());

        // Zero point snaps to grid points, half grid points and the axis
        const snapPoint = (x, y) => {
            const hx = Math.round((x - P) / (S / 2)) * (S / 2) + P;
            const hy = Math.round((y - P) / (S / 2)) * (S / 2) + P;

            if (Math.hypot(hx - x, hy - y) < 8) {
                return [hx, hy];
            }

            if (d.seg) {
                const ax = X(d.seg[0][0]);
                const ay = Y(d.seg[0][1]);
                const ux = X(d.seg[1][0]) - ax;
                const uy = Y(d.seg[1][1]) - ay;
                const t = ((x - ax) * ux + (y - ay) * uy) / (ux * ux + uy * uy);
                const px = ax + t * ux;
                const py = ay + t * uy;

                if (Math.hypot(px - x, py - y) < 8) {
                    return [px, py];
                }
            }

            return [x, y];
        };

        // Rotation snaps to multiples of 15° (45° more strongly)
        const snapAngle = (a) => {
            const n45 = Math.round(a / 45) * 45;

            if (Math.abs(n45 - a) < 5) {
                return n45;
            }

            const n15 = Math.round(a / 15) * 15;

            return Math.abs(n15 - a) < 2.5 ? n15 : a;
        };

        // First position: lying at the edge of the paper, turned away from the axis and away from Z.
        // The student has to put it in the right place himself.
        const placeGeo = () => {
            const dir = d.seg ? Math.atan2(Y(d.seg[1][1]) - Y(d.seg[0][1]), X(d.seg[1][0]) - X(d.seg[0][0])) * 180 / Math.PI : null;

            // Smallest angle between the hypotenuse or the centre line and the axis
            const off = (a) => {
                if (null === dir) {
                    return 90;
                }

                const m = (((a - dir) % 90) + 90) % 90;

                return Math.min(m, 90 - m);
            };

            const angle = [0, 15, -15, 30, -30].find((a) => off(a) >= 20) ?? 15;

            // Distance of the zero point from the axis or from Z
            const away = (x, y) => {
                if (d.seg) {
                    const ax = X(d.seg[0][0]);
                    const ay = Y(d.seg[0][1]);
                    const ux = X(d.seg[1][0]) - ax;
                    const uy = Y(d.seg[1][1]) - ay;

                    return Math.abs((x - ax) * uy - (y - ay) * ux) / Math.hypot(ux, uy);
                }

                return Math.hypot(x - X(d.center[0]), y - Y(d.center[1]));
            };

            // Hypotenuse at the top edge (tip down, scale readable) or at the bottom edge (tip up)
            const spots = [];

            for (const f of [0.5, 0.35, 0.65, 0.2, 0.8]) {
                const x = box[0] + f * (box[2] - box[0]);
                spots.push({x, y: box[1] + 4, a: angle}, {x, y: box[3] - 4, a: angle + 180});
            }

            // At the top the numbers can be read, so the top edge gets a bonus
            const score = (g) => away(g.x, g.y) + (g.y < box[1] + 10 ? 200 : 0);

            return spots.reduce((best, g) => (score(g) > score(best) + 1 ? g : best));
        };

        // Turn the Geodreieck by 180° if its handles would end up outside the board
        const towardsRoom = (g) => {
            const room = (a) => {
                const rad = a * Math.PI / 180;
                const hx = g.x - Math.sin(rad) * 34 * MM;
                const hy = g.y + Math.cos(rad) * 34 * MM;

                return Math.min(hx - box[0], box[2] - hx, hy - box[1], box[3] - hy);
            };

            return room(g.a + 180) > room(g.a) ? {...g, a: g.a + 180} : g;
        };

        const geoBtn = el.querySelector('[data-geo]');

        geoBtn?.addEventListener('click', () => {
            geo = geo ? null : placeGeo();
            geoBtn.setAttribute('aria-label', tx(geo ? 'geoHide' : 'geoShow'));
            geoBtn.title = tx(geo ? 'geoHide' : 'geoShow');
            geoBtn.setAttribute('aria-pressed', String(!!geo));
            el.querySelector('.st-geo-rot').hidden = !geo;
            render();
        });

        el.querySelectorAll('[data-geo-rot]').forEach((b) => b.addEventListener('click', () => {
            if (geo) {
                geo.a = Math.round((geo.a + +b.dataset.geoRot) / 45) * 45;
                updateGeo();
            }
        }));

        svg.addEventListener('pointerdown', (e) => {
            const p = toSvg(e);

            if (!p) {
                return;
            }

            const onGeo = geo && e.target.closest('.st-gdt');

            if (!onGeo) {
                return;
            }

            geoDrag = {rot: !!e.target.closest('.st-gdt-rot'), sx: p.x, sy: p.y, gx: geo.x, gy: geo.y, moved: false};

            try {
                svg.setPointerCapture(e.pointerId);
            } catch (err) {
                // Pointer already released: moving still works while the pointer stays on the board
            }

            e.preventDefault();
        });

        svg.addEventListener('pointerup', () => {
            if (geoDrag) {
                suppressClick = geoDrag.moved || geoDrag.rot;
                geoDrag = null;
            }
        });

        svg.addEventListener('pointercancel', () => {
            geoDrag = null;
        });

        const commit = () => {
            input.value = JSON.stringify(pts);
            input.dispatchEvent(new Event('input', {bubbles: true}));
            render();
        };

        svg.addEventListener('click', (e) => {
            // The click ended a move of the Geodreieck: no point
            if (suppressClick) {
                suppressClick = false;

                return;
            }

            if (result) {
                return;
            }

            const g = gridPoint(e);

            if (!g) {
                return;
            }

            const hit = pts.findIndex((p) => p && p[0] === g[0] && p[1] === g[1]);

            // A click on a placed point removes it, its letter is next
            if (hit >= 0) {
                pts[hit] = null;
                active = hit;
                chosen = false;
                commit();

                return;
            }

            // All points set: only move one after its letter was chosen
            if (pts[active] && !chosen) {
                return;
            }

            pts[active] = g;
            chosen = false;
            const next = pts.findIndex((p, i) => !p && i > active);
            const open = next >= 0 ? next : pts.findIndex((p) => !p);
            active = open >= 0 ? open : active;
            commit();
        });

        svg.addEventListener('pointermove', (e) => {
            if (geoDrag) {
                const p = toSvg(e);

                if (!p) {
                    return;
                }

                if (Math.hypot(p.x - geoDrag.sx, p.y - geoDrag.sy) > 4) {
                    geoDrag.moved = true;
                }

                if (geoDrag.rot) {
                    geo.a = snapAngle(Math.atan2(p.y - geo.y, p.x - geo.x) * 180 / Math.PI - 90);
                } else if (geoDrag.moved) {
                    [geo.x, geo.y] = snapPoint(geoDrag.gx + p.x - geoDrag.sx, geoDrag.gy + p.y - geoDrag.sy);
                }

                updateGeo();

                return;
            }

            if ('mouse' !== e.pointerType || !hover) {
                return;
            }

            if (result) {
                return;
            }

            const g = gridPoint(e);
            hover.setAttribute('cx', g ? X(g[0]) : -50);
            hover.setAttribute('cy', g ? Y(g[1]) : -50);
        });

        svg.addEventListener('pointerleave', () => {
            hover?.setAttribute('cx', -50);
        });

        chips.forEach((c, i) => c.addEventListener('click', () => {
            if (result) {
                return;
            }

            active = i;
            chosen = true;
            render();
        }));

        el.querySelector('[data-clear]').addEventListener('click', () => {
            if (result) {
                return;
            }

            pts = pts.map(() => null);
            active = 0;
            chosen = false;
            commit();
        });

        render();

        return {
            // Practice: show the solution and mark the student's points
            showResult(img, correct) {
                result = {img, correct};
                el.classList.add('st-board-done');
                el.querySelector('[data-clear]').hidden = true;
                render();
            },
        };
    }

    /* ---------- Construction with GeoGebra (draw.ggb) ---------- */

    // GeoGebra comes from geogebra.org. A page can use a self-hosted copy:
    // window.SchoolTestGeoGebra = {deploy: '/path/deployggb.js', codebase: '/path/HTML5/5.0/web3d/'}
    const GGB = Object.assign({deploy: 'https://www.geogebra.org/apps/deployggb.js', codebase: ''}, window.SchoolTestGeoGebra || {});

    // Move | point, intersect | line, segment, polygon, ray | perpendicular, parallel | circle through point, circle with radius, compass | delete.
    // No reflection tools and no input bar: the student has to construct.
    const GGB_TOOLBAR = '0 | 1 5 | 2 15 16 18 | 4 3 | 10 34 53 | 6';

    // Triangles: also segment with given length, midpoint, bisectors, angle with given size and measuring
    const GGB_TOOLBAR_TRI = '0 | 1 5 19 | 2 15 45 16 18 | 4 3 8 9 | 10 34 53 | 36 46 38 | 6';

    // Colours of the own board
    const GGB_COLORS = {fig: [29, 63, 143], mark: [107, 47, 168], img: [224, 138, 30], help: [80, 80, 80], ok: [26, 127, 67], bad: [196, 43, 43]};

    let ggbScript = null;
    let ggbSeq = 0;

    const loadGgb = () => {
        if (window.GGBApplet) {
            return Promise.resolve();
        }

        if (!ggbScript) {
            ggbScript = new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = GGB.deploy;
                s.async = true;
                s.onload = () => (window.GGBApplet ? resolve() : reject(new Error('GGBApplet missing')));
                s.onerror = () => {
                    s.remove();
                    ggbScript = null;
                    reject(new Error('GeoGebra not reachable'));
                };
                document.head.appendChild(s);
            });
        }

        return ggbScript;
    };

    function createGgbBoard(el) {
        const d = JSON.parse(el.dataset.draw);
        const [W, H] = d.grid;
        const n = d.n;
        // Pixels per square (as on the own board) or per cm (triangles)
        const S = d.scale || 30;
        const tri = !!d.tri;
        const input = el.querySelector('input[data-pts]');
        const chips = [...el.querySelectorAll('[data-chip]')];
        const host = el.querySelector('.st-ggb-app');
        const msg = el.querySelector('.st-ggb-msg');
        // The image points are the GeoGebra points named A', B', …; triangles: A, B, C
        const NAMES = d.names || Array.from({length: n}, (_, i) => `${LETTERS[i]}'`);
        const given = new Set();
        let pts = parsePoints(input.value, n);
        let edges = parseEdges(input.value, n);
        // Segments that join two image points (for the colours after checking)
        let edgeSegs = [];
        // Objects of the solution drawn after checking
        let solutionObjs = [];
        let api = null;
        let ready = false;
        let armed = -1;
        let result = null;
        let view = null;
        let syncTimer = null;
        let lastAdd = 0;
        let pointer = null;

        const num = (v) => String(+(+v).toFixed(4));
        const xy = (p) => `(${num(p[0])}, ${num(p[1])})`;
        const color = (name, c) => api.setColor(name, c[0], c[1], c[2]);
        const isPoint = (name) => api.exists(name) && 'point' === api.getObjectType(name);

        const renderChips = () => {
            chips.forEach((c, i) => {
                c.classList.toggle('on', i === armed && !result);
                c.classList.toggle('set', !!pts[i]);
                c.setAttribute('aria-pressed', String(i === armed));
            });
        };

        // Answer: coordinates of A', B', … in squares (y up), as on the own board
        const sync = () => {
            clearTimeout(syncTimer);
            syncTimer = null;

            if (!ready || result) {
                return;
            }

            // A point on an intersection hangs on its lines: make it free, so deleting a construction
            // line does not delete the point (it keeps its place)
            NAMES.forEach((name) => {
                if (isPoint(name) && api.isDefined(name) && !api.isIndependent(name)) {
                    const x = api.getXcoord(name);
                    const y = api.getYcoord(name);
                    api.evalCommand(`${name} = (${x.toFixed(6)}, ${y.toFixed(6)})`);
                    styleAnswer(name);
                    // No undo point here: after an undo this would cut off the redo steps
                }
            });

            // Triangles may lie anywhere (only the measures count), image points stay on the sheet
            const clamp = (v, hi) => +(tri ? v : Math.min(hi, Math.max(0, v))).toFixed(tri ? 4 : 3);
            const raw = NAMES.map((name) => (isPoint(name) && api.isDefined(name) ? [api.getXcoord(name), api.getYcoord(name)] : null));
            const next = raw.map((p) => (p ? [clamp(p[0], W), clamp(p[1], H)] : null));

            // Segments whose ends lie on two image points (also from the polygon tool)
            const at = (x, y) => raw.findIndex((p) => p && Math.hypot(p[0] - x, p[1] - y) < 0.005);
            const found = {};
            edgeSegs = [];

            api.getAllObjectNames('segment').forEach((seg) => {
                if (given.has(seg) || !api.isDefined(seg)) {
                    return;
                }

                const v = (k, c) => +api.getValue(`${c}(Point(${seg}, ${k}))`);
                const i = at(v(0, 'x'), v(0, 'y'));
                const j = at(v(1, 'x'), v(1, 'y'));

                if (i >= 0 && j >= 0 && i !== j) {
                    found[`${Math.min(i, j)}-${Math.max(i, j)}`] = [Math.min(i, j), Math.max(i, j)];
                    edgeSegs.push(seg);
                }
            });

            const nextEdges = Object.keys(found).sort().map((k) => found[k]);

            if (JSON.stringify([next, nextEdges]) !== JSON.stringify([pts, edges])) {
                pts = next;
                edges = nextEdges;
                input.value = JSON.stringify([...pts, edges]);
                input.dispatchEvent(new Event('input', {bubbles: true}));
            }

            renderChips();
        };

        const later = () => {
            if (!syncTimer) {
                syncTimer = setTimeout(sync, 120);
            }
        };

        const styleAnswer = (name) => {
            color(name, GGB_COLORS.img);
            api.setPointSize(name, 5);
            api.setLabelVisible(name, true);
        };

        // An image point that is replaced stays as an ordinary helper point
        const retire = (name) => {
            let k = 1;

            while (api.exists(`P_${k}`)) {
                ++k;
            }

            api.renameObject(name, `P_${k}`);
            color(`P_${k}`, GGB_COLORS.help);
            api.setPointSize(`P_${k}`, 3);
        };

        // The point becomes the chosen image point (A', B', …)
        const assign = (name) => {
            const i = armed;

            // Another image point or vertex may take the name too (it gives up its own)
            if (i < 0 || result || !isPoint(name) || given.has(name) || name === NAMES[i]) {
                return;
            }

            armed = -1;
            renderChips();

            // Not inside GeoGebra's own event
            setTimeout(() => {
                if (!api.exists(name)) {
                    return;
                }

                if (api.exists(NAMES[i])) {
                    retire(NAMES[i]);
                }

                api.renameObject(name, NAMES[i]);
                styleAnswer(NAMES[i]);
                // Undo and redo keep the image point
                api.setUndoPoint();
                api.setMode(0);
                sync();
            }, 0);
        };

        // With the point tool, a click on an existing point creates nothing: take the nearest point instead
        const nearest = () => {
            const canvas = [...host.querySelectorAll('canvas')].sort((a, b) => b.width * b.height - a.width * a.height)[0];

            if (!canvas || !pointer || !view) {
                return null;
            }

            const r = canvas.getBoundingClientRect();
            const ux = view.x0 + (pointer[0] - r.left) / r.width * (view.x1 - view.x0);
            const uy = view.y1 - (pointer[1] - r.top) / r.height * (view.y1 - view.y0);
            let best = null;
            let dist = 12 / r.width * (view.x1 - view.x0);

            api.getAllObjectNames('point').forEach((name) => {
                if (given.has(name) || name === NAMES[armed] || !api.isDefined(name) || !api.getVisible(name)) {
                    return;
                }

                const dd = Math.hypot(api.getXcoord(name) - ux, api.getYcoord(name) - uy);

                if (dd < dist) {
                    dist = dd;
                    best = name;
                }
            });

            return best;
        };

        const applyResult = () => {
            armed = -1;
            api.setMode(0);
            const style = (name, thickness) => {
                color(name, GGB_COLORS.ok);
                api.setLineStyle(name, 1);
                api.setLineThickness(name, thickness);
                api.setLabelVisible(name, false);
                api.setFixed(name, true, false);
            };

            const last = result.correct.length - 1;

            // Triangle: the solution laid onto the student's side AB, on the side of C
            if (tri) {
                const sh = result.shape || [];

                if (sh.length === 3 && isPoint(NAMES[0]) && isPoint(NAMES[1])) {
                    const A = [api.getXcoord(NAMES[0]), api.getYcoord(NAMES[0])];
                    const B = [api.getXcoord(NAMES[1]), api.getYcoord(NAMES[1])];
                    const len = Math.hypot(B[0] - A[0], B[1] - A[1]) || 1;
                    const u = [(B[0] - A[0]) / len, (B[1] - A[1]) / len];
                    let side = 1;

                    if (isPoint(NAMES[2])) {
                        const C = [api.getXcoord(NAMES[2]), api.getYcoord(NAMES[2])];
                        side = u[0] * (C[1] - A[1]) - u[1] * (C[0] - A[0]) < 0 ? -1 : 1;
                    }

                    const place = (p) => [A[0] + p[0] * u[0] - side * p[1] * u[1], A[1] + p[0] * u[1] + side * p[1] * u[0]];
                    const polyT = api.evalCommandGetLabels(`Polygon(${sh.map(place).map(xy).join(', ')})`).split(',').filter(Boolean);
                    solutionObjs.push(...polyT);
                    polyT.forEach((name) => style(name, 4));
                    api.setFilling(polyT[0], 0);
                }

                edgeSegs.forEach((seg) => api.exists(seg) && color(seg, result.correct[last] ? GGB_COLORS.ok : GGB_COLORS.bad));
                NAMES.forEach((name) => isPoint(name) && api.setFixed(name, true, false));

                return;
            }

            // Solution: green dashed figure, circles show the tolerance
            const poly = api.evalCommandGetLabels(`Polygon(${result.img.map(xy).join(', ')})`).split(',').filter(Boolean);
            solutionObjs.push(...poly);
            poly.forEach((name) => style(name, 4));
            api.setFilling(poly[0], 0);
            result.img.forEach((q) => {
                const c = api.evalCommandGetLabels(`Circle(${xy(q)}, ${num(d.tol || 0.6)})`);
                solutionObjs.push(c);
                style(c, 2);
            });

            NAMES.forEach((name, i) => {
                if (isPoint(name)) {
                    color(name, result.correct[i] ? GGB_COLORS.ok : GGB_COLORS.bad);
                    api.setFixed(name, true, false);
                }
            });

            // Segments of the image figure: green if the figure is joined correctly
            edgeSegs.forEach((seg) => api.exists(seg) && color(seg, result.correct[last] ? GGB_COLORS.ok : GGB_COLORS.bad));
        };

        // Construction with the given figure; it is loaded as a file, so undo cannot go further back
        const build = (a) => {
            api = a;
            api.setRepaintingActive(false);

            // Graphics view in pixels: one square = S pixels, figure in the middle
            const corner = api.evalCommandGetLabels('Corner(5)');
            const w = api.getXcoord(corner);
            const h = api.getYcoord(corner);
            api.deleteObject(corner);
            // Reflections: figure in the middle; triangles: origin bottom left, 1 unit = 1 cm
            const x0 = tri ? 0 : W / 2 - w / 2 / S;
            const y0 = tri ? 0 : H / 2 - h / 2 / S;
            view = {x0, x1: x0 + w / S, y0, y1: y0 + h / S};
            api.setCoordSystem(view.x0, view.x1, view.y0, view.y1);
            api.setAxesVisible(false, false);
            api.setGridVisible(false);

            const fix = (name, c) => {
                given.add(name);
                api.setFixed(name, true, true);
                color(name, c);
                api.setLabelVisible(name, true);
            };

            if (d.seg) {
                api.evalCommand(`s = Line(${xy(d.seg[0])}, ${xy(d.seg[1])})`);
                fix('s', GGB_COLORS.mark);
                api.setLineThickness('s', 5);
            }

            if (d.center) {
                api.evalCommand(`Z = ${xy(d.center)}`);
                fix('Z', GGB_COLORS.mark);
                api.setPointSize('Z', 5);
            }

            d.pts.forEach((p, i) => {
                api.evalCommand(`${LETTERS[i]} = ${xy(p)}`);
                fix(LETTERS[i], GGB_COLORS.fig);
                api.setPointSize(LETTERS[i], 5);
            });

            if (d.pts.length > 2) {
                const poly = api.evalCommandGetLabels(`Polygon(${LETTERS.slice(0, d.pts.length).split('').join(', ')})`).split(',').filter(Boolean);
                poly.forEach((name) => {
                    given.add(name);
                    api.setFixed(name, true, false);
                    color(name, GGB_COLORS.fig);
                    api.setLabelVisible(name, false);
                });
                api.setFilling(poly[0], 0.12);
            }

            // Saved answers (resume after a lock)
            pts.forEach((p, i) => {
                if (p) {
                    api.evalCommand(`${NAMES[i]} = ${xy(p)}`);
                    styleAnswer(NAMES[i]);
                }
            });

            edges.forEach(([i, j]) => {
                if (pts[i] && pts[j]) {
                    api.evalCommand(`Segment(${NAMES[i]}, ${NAMES[j]})`);
                }
            });

            api.setRepaintingActive(true);
            // A construction saved in this tab (page reloaded) replaces the fresh one, helper lines included
            api.getBase64((file) => api.setBase64(el.stRestore || file, listen));
        };

        const listen = () => {
            if (ready) {
                return;
            }

            ready = true;
            msg.hidden = true;
            api.setMode(0);

            api.registerAddListener((name) => {
                lastAdd = Date.now();

                if (armed >= 0 && 1 === api.getMode()) {
                    assign(name);
                } else if (NAMES.includes(name) && isPoint(name)) {
                    // GeoGebra names the first points A, B, C by itself
                    setTimeout(() => api.exists(name) && styleAnswer(name), 0);
                }

                later();
            });
            api.registerRemoveListener(later);
            api.registerRenameListener(later);
            api.registerUpdateListener(later);
            api.registerClientListener((e) => {
                const type = e.type;

                if ('select' === type && armed >= 0 && [0, 1].includes(api.getMode())) {
                    assign(e.target);
                } else if ('mouseDown' === type && armed >= 0 && 1 === api.getMode()) {
                    const t0 = Date.now();
                    setTimeout(() => {
                        const near = armed >= 0 && lastAdd < t0 ? nearest() : null;

                        if (near) {
                            assign(near);
                        }
                    }, 150);
                } else if ('setMode' === type && armed >= 0) {
                    // Another tool: the chosen image point waits no longer (the event comes before the switch)
                    setTimeout(() => {
                        if (armed >= 0 && ![0, 1].includes(api.getMode())) {
                            armed = -1;
                            renderChips();
                        }
                    }, 0);
                } else if (['undo', 'redo', 'deselect', 'dragEnd', 'renameComplete'].includes(type)) {
                    later();
                }
            });
            host.addEventListener('pointerdown', (e) => {
                pointer = [e.clientX, e.clientY];
            }, true);

            if (result) {
                applyResult();
            }

            renderChips();
        };

        const start = () => {
            msg.hidden = false;
            msg.textContent = tx('ggbLoading');

            loadGgb().then(() => {
                host.id = `st-ggb-${++ggbSeq}`;
                const applet = new window.GGBApplet({
                    id: host.id.replace(/-/g, '_'),
                    appName: 'classic',
                    width: 640,
                    height: 520,
                    perspective: 'G',
                    showToolBar: true,
                    customToolBar: tri ? GGB_TOOLBAR_TRI : GGB_TOOLBAR,
                    showMenuBar: false,
                    showAlgebraInput: false,
                    enableRightClick: false,
                    enableShiftDragZoom: false,
                    enableLabelDrags: false,
                    showResetIcon: false,
                    showZoomButtons: false,
                    showFullscreenButton: false,
                    enableUndoRedo: true,
                    preventFocus: true,
                    language: lang,
                    borderColor: '#d0d5dd',
                    scaleContainerClass: 'st-ggb-wrap',
                    allowUpscale: false,
                    appletOnLoad: (a) => {
                        if (!api) {
                            build(a);
                        }
                    },
                }, true);

                if (GGB.codebase) {
                    applet.setHTML5Codebase(GGB.codebase);
                }

                applet.inject(host.id);
            }).catch(() => {
                msg.innerHTML = `${esc(tx('ggbError'))} <button type="button" class="st-link" data-ggb-retry>${esc(tx('ggbRetry'))}</button>`;
                msg.querySelector('[data-ggb-retry]').addEventListener('click', start);
            });
        };

        chips.forEach((c, i) => c.addEventListener('click', () => {
            if (result) {
                return;
            }

            armed = armed === i ? -1 : i;

            if (ready) {
                api.setMode(armed >= 0 ? 1 : 0);
            }

            renderChips();
        }));

        // Hide the construction lines and helper points (not deleted), show them again
        let hidden = [];
        const helpBtn = el.querySelector('[data-help-lines]');

        helpBtn.addEventListener('click', () => {
            if (!ready) {
                return;
            }

            if (hidden.length) {
                hidden.forEach((name) => api.exists(name) && api.setVisible(name, true));
                hidden = [];
            } else {
                sync();
                hidden = api.getAllObjectNames().filter((name) => !given.has(name) && !NAMES.includes(name) && !edgeSegs.includes(name)
                    && 'polygon' !== api.getObjectType(name) && api.getVisible(name));

                // Solution drawn after checking stays visible
                if (result) {
                    hidden = hidden.filter((name) => !solutionObjs.includes(name));
                }

                hidden.forEach((name) => api.setVisible(name, false));
            }

            helpBtn.textContent = tx(hidden.length ? 'helpShow' : 'helpHide');
            helpBtn.setAttribute('aria-pressed', String(hidden.length > 0));
        });

        el.querySelector('[data-clear]').addEventListener('click', () => {
            if (result || !ready) {
                return;
            }

            NAMES.forEach((name) => api.exists(name) && api.deleteObject(name));
            api.setUndoPoint();
            armed = -1;
            sync();
        });

        // GeoGebra is big: load it when the task comes into view
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    io.disconnect();
                    start();
                }
            }, {rootMargin: '300px'});
            io.observe(el);
        } else {
            start();
        }

        renderChips();

        return {
            // The whole construction (helper lines included) for the browser storage
            snapshot() {
                if (result) {
                    return null;
                }

                if (!ready) {
                    return el.stRestore || null;
                }

                try {
                    api.setRepaintingActive(false);
                    hidden.forEach((name) => api.exists(name) && api.setVisible(name, true));
                    const file = api.getBase64();
                    hidden.forEach((name) => api.exists(name) && api.setVisible(name, false));
                    api.setRepaintingActive(true);

                    return 'string' === typeof file && file ? file : null;
                } catch (e) {
                    return null;
                }
            },
            // Practice: show the solution and mark the student's points
            showResult(img, correct, shape) {
                result = {img, correct, shape};
                el.classList.add('st-board-done');
                el.querySelector('[data-clear]').hidden = true;
                renderChips();

                if (ready) {
                    applyResult();
                }
            },
        };
    }

    // Filled means: a value in the input, for drawings at least one point
    const isFilled = (inp) => {
        if (inp.dataset.sym) {
            const sym = parseSym(inp.value);

            return parsePoints(inp.value, 1).some(Boolean) || sym.axes.length > 0 || sym.none;
        }

        return inp.dataset.pts ? parsePoints(inp.value, +inp.dataset.pts).some(Boolean) : '' !== inp.value.trim();
    };

    // Cards in order: the order of the card indices, null as long as nothing was moved
    const jsonValue = (inp) => {
        try {
            const v = JSON.parse(inp.value || 'null');

            return Array.isArray(v) ? v : null;
        } catch (e) {
            return null;
        }
    };

    // Value of one input for the answers object
    const inputValue = (inp) => {
        if (inp.dataset.json) {
            return jsonValue(inp);
        }

        if (!inp.dataset.pts) {
            return inp.value;
        }

        const pts = parsePoints(inp.value, +inp.dataset.pts);

        // Symmetry: [Z, segments, axes, none]
        if (inp.dataset.sym) {
            const sym = parseSym(inp.value);

            return [...pts, [], sym.axes, sym.none];
        }

        // GeoGebra: the segments between the image points follow the points
        return inp.dataset.edges ? [...pts, parseEdges(inp.value, +inp.dataset.pts)] : pts;
    };

    // Symmetry card: the lines drawn as axes [x, y, dx, dy] and "no symmetry"
    function parseSym(value) {
        let v = [];

        try {
            v = JSON.parse(value || '[]');
        } catch (e) {
            v = [];
        }

        const axes = Array.isArray(v) && Array.isArray(v[2]) ? v[2].filter((l) => Array.isArray(l) && 4 === l.length && l.every((x) => Number.isFinite(+x))).map((l) => l.map(Number)) : [];

        return {axes, none: Array.isArray(v) && true === v[3]};
    }

    function parseEdges(value, n) {
        let v = [];

        try {
            v = JSON.parse(value || '[]');
        } catch (e) {
            v = [];
        }

        return Array.isArray(v) && Array.isArray(v[n]) ? v[n].filter((e) => Array.isArray(e) && 2 === e.length).map((e) => [+e[0], +e[1]]) : [];
    }


    document.querySelectorAll('[data-school-test]').forEach((root) => init(root));
    document.querySelectorAll('[data-school-test-practice]').forEach((root) => initPractice(root));

    function init(root) {
        let api;
        root.classList.add('st-space');

        try {
            api = JSON.parse(root.dataset.schoolTest);
        } catch (e) {
            return;
        }

        // Teacher preview from the backend: no code, nothing saved, no SEB, no lock
        const preview = !!api.preview;
        const PREVIEW_CODE = '00000';

        const st = {
            code: '',
            username: '',
            token: '',
            student: '',
            test: '',
            sections: [],
            answers: {},
            lockOnLeave: true,
            armed: false,
            dirty: false,
            saveTimer: null,
            deadline: 0,
            clock: null,
        };

        /* ---------- Server ---------- */

        // This tab: code, token and GeoGebra constructions, so a reload does not throw the student out
        const KEY = 'st-test:' + (api.start || '');

        function remember() {
            if (!st.code) {
                return;
            }

            const prev = store.get(KEY);
            store.set(KEY, {code: st.code, username: st.username, token: st.token, lang, ggb: ggbSnapshots(root, prev && prev.code === st.code ? prev.ggb : {})});
        }

        async function post(action, data) {
            await sebReady;

            const res = await fetch(api[action], {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                credentials: 'same-origin',
                body: JSON.stringify({...data, seb: sebInfo()}),
            });

            return res.json();
        }

        // Survives page unload (tab closed, reload)
        function beacon(action, data) {
            const body = JSON.stringify({...data, seb: sebInfo()});

            if (navigator.sendBeacon && navigator.sendBeacon(api[action], new Blob([body], {type: 'application/json'}))) {
                return;
            }

            fetch(api[action], {method: 'POST', headers: {'Content-Type': 'application/json'}, body, keepalive: true, credentials: 'same-origin'}).catch(() => {});
        }

        function handle(res) {
            switch (res.state) {
                case 'running':
                    return showTest(res);
                case 'resume_required':
                    st.student = res.student;
                    st.test = res.test;
                    return showResume(tx('interrupted'));
                case 'locked':
                    return showResume(tx('left'));
                case 'finished':
                    return showFinished(res);
                default:
                    return null;
            }
        }

        /* ---------- Screens ---------- */

        function message(cls, text) {
            const m = root.querySelector('.st-msg');

            if (m) {
                m.className = 'st-msg ' + cls;
                m.innerHTML = text;
            }
        }

        function stopClock() {
            clearInterval(st.clock);
            st.clock = null;
        }

        function fmtTime(sec) {
            sec = Math.max(0, Math.ceil(sec));

            return `${Math.floor(sec / 60)}:${String(sec % 60).padStart(2, '0')}`;
        }

        function tick() {
            const el = root.querySelector('.st-clock');
            const left = (st.deadline - Date.now()) / 1000;

            if (el) {
                el.textContent = tx('remaining', fmtTime(left));
                el.className = 'st-clock' + (left <= 60 ? ' bad' : left <= 300 ? ' warn' : '');
            }

            if (left <= 0) {
                stopClock();
                message('warn', tx('timeUpSubmitting'));
                submit();
            }
        }

        function showPreviewStart() {
            root.innerHTML = `
                <div class="st-card st-login">
                    ${langPicker()}
                    <h2>${tx('previewTitle')}</h2>
                    <p><strong>${esc(api.title || '')}</strong></p>
                    <p>${tx('previewNote')}</p>
                    <p><button type="button" class="st-btn" data-act="pstart">${tx('previewStart')}</button></p>
                    <div class="st-msg" aria-live="polite"></div>
                </div>`;
            root.lang = lang;
            bindPicker(root, showLogin);
            root.querySelector('[data-act="pstart"]').addEventListener('click', async () => {
                st.code = PREVIEW_CODE;
                message('', tx('wait'));

                try {
                    const res = await post('start', {code: PREVIEW_CODE, lang});

                    if ('error' === res.state) {
                        message('bad', esc(errorText(res, 'noConnection')));

                        return;
                    }

                    handle(res);
                } catch (err) {
                    message('bad', tx('noConnection'));
                }
            });
        }

        function showLogin() {
            stopClock();
            disarm();

            if (preview) {
                showPreviewStart();

                return;
            }

            root.innerHTML = `
                <div class="st-card st-login">
                    ${langPicker()}
                    <h2>${tx('startTitle')}</h2>
                    <p>${tx('enterCode')}</p>
                    <form class="st-loginform" novalidate>
                        <label class="st-field"><span>${tx('username')}</span>
                            <input id="st-user" class="st-user" type="text" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" maxlength="64" placeholder="${esc(tx('usernamePh'))}" value="${esc(st.username)}">
                        </label>
                        <label class="st-field"><span>${tx('code')}</span>
                            <input id="st-code" class="st-code" inputmode="numeric" autocomplete="off" maxlength="5" pattern="[0-9]{5}" placeholder="12345">
                        </label>
                        <button type="submit" class="st-btn">${tx('start')}</button>
                    </form>
                    <div class="st-msg" aria-live="polite"></div>
                </div>`;
            root.lang = lang;
            bindPicker(root, showLogin);
            const input = root.querySelector('#st-code');
            const userInput = root.querySelector('#st-user');
            // Digits only, at most five
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D/g, '').slice(0, 5);
            });
            (st.username ? input : userInput).focus();
            root.querySelector('form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const code = input.value.replace(/\D/g, '');
                const username = userInput.value.trim();

                if ('' === username) {
                    message('warn', tx('enterUsername'));
                    userInput.focus();

                    return;
                }

                if (5 !== code.length) {
                    message('warn', tx('codeFive'));
                    input.focus();

                    return;
                }

                st.code = code;
                st.username = username;
                message('', tx('wait'));

                try {
                    const res = await post('start', {code, username, lang});

                    if ('error' === res.state) {
                        message('bad', esc(errorText(res, 'noConnection')));

                        return;
                    }

                    handle(res);
                } catch (err) {
                    message('bad', tx('noConnection'));
                }
            });
        }

        function showResume(reason) {
            stopClock();
            disarm();
            root.innerHTML = `
                <div class="st-card st-locked">
                    <h2>${tx('lockedTitle')}</h2>
                    <p><strong>${esc(st.student)}</strong>${st.test ? ' · ' + esc(st.test) : ''}</p>
                    <p>${esc(reason)} ${tx('lockedText')}</p>
                    <form class="st-row" novalidate>
                        <label class="st-sr" for="st-resume">${tx('resumeCode')}</label>
                        <input id="st-resume" type="text" class="st-code st-resume" style="-webkit-text-security: disc; text-security: disc;" autocomplete="off" data-lpignore="true" data-1p-ignore autocapitalize="characters" spellcheck="false" maxlength="6" placeholder="••••••">
                        <button type="submit" class="st-btn">${tx('continue')}</button>
                    </form>
                    <div class="st-msg" aria-live="polite"></div>
                    <p><button type="button" class="st-link" data-act="other">${tx('otherCode')}</button></p>
                </div>`;
            root.querySelector('[data-act="other"]').addEventListener('click', showLogin);
            // Letters and digits only, at most six, in capitals
            const resumeInput = root.querySelector('#st-resume');
            resumeInput.addEventListener('input', () => {
                resumeInput.value = resumeInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
            });
            resumeInput.focus();
            root.querySelector('form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const resumeInput = root.querySelector('#st-resume');
                const resumeCode = resumeInput.value.trim();
                resumeInput.value = '';

                if (!resumeCode) {
                    message('warn', tx('enterResume'));

                    return;
                }

                try {
                    const res = await post('resume', {code: st.code, username: st.username, resumeCode, lang});

                    if ('error' === res.state) {
                        message('bad', esc(errorText(res, 'noConnection')));

                        return;
                    }

                    handle(res);
                } catch (err) {
                    message('bad', tx('noConnection'));
                }
            });
        }

        function showFinished(res) {
            stopClock();
            disarm();
            st.token = '';
            store.remove(KEY);
            root.innerHTML = `
                <div class="st-card st-finished">
                    <h2>${res.already ? tx('alreadyDone') : tx('handedIn')}</h2>
                    ${res.timeUp ? `<p>${tx('timeUpAuto')}</p>` : ''}
                    <p><strong>${esc(res.student)}</strong> · ${esc(res.test)}</p>
                    <p class="st-score">${tx('score', res.points, res.max)}${preview && res.grade ? ` · ${tx('gradeIs', esc(res.grade))}` : ''}</p>
                    ${preview ? `<p class="st-row"><a class="st-btn" href="${esc(api.evaluation)}" target="_blank" rel="noopener">${tx('previewEval')}</a> <button type="button" class="st-link" data-act="again">${tx('previewAgain')}</button></p>` : `<p>${tx('gradeFromTeacher')}</p>`}
                    <div class="st-msg" aria-live="polite"></div>
                </div>`;

            if (preview) {
                root.querySelector('[data-act="again"]').addEventListener('click', async () => {
                    st.code = PREVIEW_CODE;

                    try {
                        handle(await post('restart', {code: PREVIEW_CODE, lang}));
                    } catch (err) {
                        message('bad', tx('noConnection'));
                    }
                });
            }
        }

        function showTest(res) {
            st.token = res.token;
            st.student = res.student;
            st.test = res.test;
            st.sections = res.sections;
            st.lockOnLeave = !!res.lockOnLeave;
            st.answers = res.answers && 'object' === typeof res.answers ? res.answers : {};
            const timed = null !== res.remaining && undefined !== res.remaining;

            let total = 0;
            const sections = st.sections.map((sec, si) => {
                const pts = sec.tasks.reduce((s, t) => s + t.points, 0);
                total += pts;
                const one = sec.tasks.some((t) => ['table', 'points', 'angles', 'symmetry', 'formula'].includes(t.a.type));

                return `
                    <section class="st-section">
                        <h3><span class="st-letter">${String.fromCharCode(65 + si)}</span>${esc(sec.title)}<span class="st-pts">${tx('pts', pts)}</span></h3>
                        <p class="st-instr">${esc(sec.instruction)}</p>
                        <ol class="st-tasks${one ? ' st-one' : ''}">${sec.tasks.map((t, ti) => taskHtml(t, ti)).join('')}</ol>
                    </section>`;
            }).join('');

            root.innerHTML = `
                <div class="st-test">
                    <div class="st-head">
                        <div><h2>${esc(st.test)}</h2><div>${esc(st.student)} · ${tx('points', total)}${timed ? ` · ${tx('minutes', res.timeLimit)}` : ''}</div></div>
                        <div class="st-status">${timed ? '<div class="st-clock" role="timer"></div>' : ''}<div class="st-saved" aria-live="polite">${tx('saved')}</div></div>
                    </div>
                    ${preview ? `<div class="st-warnbox st-previewbox"><p>${tx('previewBanner')}</p>${curateHtml(res.curate)}</div>` : ''}
                    ${st.lockOnLeave ? `<p class="st-warnbox">${tx('stayHere')}</p>` : ''}
                    ${sections}
                    <div class="st-submit">
                        <button type="button" class="st-btn" data-act="submit">${tx('handIn')}</button>
                        <div class="st-confirm" hidden></div>
                    </div>
                    <div class="st-msg" aria-live="polite"></div>
                </div>`;

            fillAnswers();
            // Constructions saved in this tab before a reload (same student)
            const saved = store.get(KEY);

            if (saved && saved.code === st.code) {
                setRestore(root, saved.ggb);
            }

            mountBoards(root);
            bindInputs();
            stopClock();
            remember();

            if (timed) {
                st.deadline = Date.now() + res.remaining * 1000;
                tick();
                st.clock = setInterval(tick, 1000);
            }

            root.querySelector('[data-act="submit"]').addEventListener('click', askSubmit);

            if (preview && 'ok' === res.curate) {
                root.querySelector('.st-test').classList.add('st-curating');
                bindCurate();
            }

            const first = root.querySelector('.st-test input:not([type="hidden"])');

            if (first) {
                first.focus({preventScroll: true});
            }

            // Arm the lock a moment later, so focus changes during rendering do not count
            setTimeout(() => {
                st.armed = true;
            }, 1500);
        }

        /* ---------- Preview: replace tasks the teacher does not like ---------- */

        function curateHtml(curate) {
            if ('ok' === curate) {
                return `<p>${tx('curateOk')}</p><p><button type="button" class="st-link" data-act="renew">${tx('renewAll')}</button></p>`;
            }

            if ('started' === curate || 'individual' === curate) {
                return `<p>${tx('started' === curate ? 'curateStarted' : 'curateIndividual')}</p>`;
            }

            return '';
        }

        function bindCurate() {
            root.querySelectorAll('.st-test .st-task[data-task]').forEach((li) => {
                const m = /^s(\d+)t(\d+)$/.exec(li.dataset.task || '');

                if (!m) {
                    return;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'st-replace';
                btn.textContent = '↻ ' + tx('replaceTask');
                btn.addEventListener('click', () => curate('replace', {section: +m[1], task: +m[2]}, li.dataset.task));
                li.appendChild(btn);
            });

            const renew = root.querySelector('[data-act="renew"]');

            if (renew) {
                renew.addEventListener('click', () => {
                    if (window.confirm(tx('renewConfirm'))) {
                        curate('renew', {}, null);
                    }
                });
            }
        }

        async function curate(action, data, taskId) {
            const y = window.scrollY;
            root.querySelectorAll('.st-replace, [data-act="renew"]').forEach((b) => {
                b.disabled = true;
            });

            try {
                const res = await post(action, Object.assign({code: st.code, answers: st.answers, lang}, data));

                if ('error' === res.state) {
                    message('bad', esc(res.message || tx('noConnection')));
                    root.querySelectorAll('.st-replace, [data-act="renew"]').forEach((b) => {
                        b.disabled = false;
                    });

                    return;
                }

                handle(res);
                window.scrollTo(0, y);
                const li = taskId ? root.querySelector(`.st-task[data-task="${taskId}"]`) : null;

                if (li) {
                    li.classList.add('st-replaced');
                    setTimeout(() => li.classList.remove('st-replaced'), 1600);
                }
            } catch (err) {
                message('bad', tx('noConnection'));
            }
        }

        function fillAnswers() {
            fillInputs(root.querySelector('.st-test'), st.answers);
        }

        function bindInputs() {
            root.querySelectorAll('.st-test input[data-k]').forEach((inp) => {
                inp.addEventListener('input', () => {
                    const k = inp.dataset.k;

                    if (inp.dataset.part) {
                        st.answers[k] = Object.assign({}, st.answers[k] || {}, {[inp.dataset.part]: inp.value});
                    } else if (undefined !== inp.dataset.col) {
                        st.answers[k] = Object.assign({}, st.answers[k] || {}, {[inp.dataset.col]: inp.value});
                    } else {
                        st.answers[k] = inputValue(inp);
                    }

                    scheduleSave();
                });

                inp.addEventListener('keydown', (e) => {
                    if ('Enter' === e.key) {
                        e.preventDefault();
                        focusNext(inp);
                    }

                    // "/" in the numerator jumps to the denominator
                    if ('/' === e.key && 'n' === inp.dataset.part) {
                        e.preventDefault();
                        const d = inp.parentNode.querySelector('[data-part="d"]');

                        if (d) {
                            d.focus();
                        }
                    }
                });
            });
        }

        function focusNext(inp) {
            const all = [...root.querySelectorAll('.st-test input[data-k]:not([type="hidden"])')];
            const next = all[all.indexOf(inp) + 1];

            if (next) {
                next.focus();
            }
        }

        function setSaved(text, cls) {
            const s = root.querySelector('.st-saved');

            if (s) {
                s.textContent = text;
                s.className = 'st-saved ' + (cls || '');
            }
        }

        function scheduleSave() {
            st.dirty = true;
            setSaved(tx('saving'), 'busy');
            clearTimeout(st.saveTimer);
            st.saveTimer = setTimeout(save, 1200);
        }

        async function save() {
            if (!st.token) {
                return;
            }

            st.dirty = false;

            try {
                const res = await post('save', {code: st.code, token: st.token, answers: st.answers});

                if ('saved' === res.state) {
                    setSaved(tx('saved'), '');

                    // The server clock is the reference
                    if (null !== res.remaining && undefined !== res.remaining && st.clock) {
                        st.deadline = Date.now() + res.remaining * 1000;
                    }
                } else {
                    handle(res);
                }
            } catch (err) {
                st.dirty = true;
                setSaved(tx('retry'), 'bad');
                clearTimeout(st.saveTimer);
                st.saveTimer = setTimeout(save, 4000);
            }
        }

        function askSubmit() {
            const box = root.querySelector('.st-confirm');
            // A task counts as answered as soon as one of its fields is filled (fractions: whole number alone is fine).
            // Table cells are counted one by one.
            const groups = {};

            root.querySelectorAll('.st-test input[data-k]').forEach((i) => {
                const key = undefined !== i.dataset.col ? i.dataset.k + '/' + i.dataset.col : i.dataset.k;
                groups[key] = groups[key] || isFilled(i);
            });
            const empty = Object.values(groups).filter((filled) => !filled).length;
            box.hidden = false;
            box.innerHTML = `
                <p>${tx('confirm')}${empty ? ' ' + (1 === empty ? tx('oneOpen') : tx('nOpen', empty)) : ''}</p>
                <div class="st-row"><button type="button" class="st-btn" data-act="yes">${tx('yesHandIn')}</button><button type="button" class="st-btn st-btn2" data-act="no">${tx('keepGoing')}</button></div>`;
            box.querySelector('[data-act="no"]').addEventListener('click', () => {
                box.hidden = true;
            });
            box.querySelector('[data-act="yes"]').addEventListener('click', submit);
            box.querySelector('[data-act="yes"]').focus();
        }

        async function submit() {
            stopClock();
            disarm();
            clearTimeout(st.saveTimer);
            message('', tx('handingIn'));

            try {
                const res = await post('submit', {code: st.code, token: st.token, answers: st.answers});
                handle(res);
            } catch (err) {
                st.armed = true;
                message('bad', tx('noConnKeep'));
            }
        }

        /* ---------- Leaving the page ---------- */

        function disarm() {
            st.armed = false;
        }

        function leave(reason) {
            if (!st.armed || !st.token) {
                return;
            }

            clearTimeout(st.saveTimer);
            remember();
            beacon('lock', {code: st.code, token: st.token, reason, answers: st.answers});

            if (st.lockOnLeave) {
                st.armed = false;
                st.token = '';
                showResume(tx('left'));
            }
        }

        // Lock only when the page itself is left: other tab, minimized window, reload,
        // navigation or closing. A click into the address bar or another program
        // (window blur) does not count.
        document.addEventListener('visibilitychange', () => {
            if ('hidden' === document.visibilityState) {
                leave('hidden');
            }
        });
        window.addEventListener('pagehide', () => leave('pagehide'));

        // Constructions and the token follow the answers into the tab's storage
        let rememberTimer = null;
        root.addEventListener('input', () => {
            if (st.token) {
                clearTimeout(rememberTimer);
                rememberTimer = setTimeout(remember, 600);
            }
        });

        // Page reloaded: a running test without lock goes on, otherwise the resume screen comes directly
        const saved = store.get(KEY);

        if (saved && /^\d{5}$/.test(String(saved.code || ''))) {
            st.code = saved.code;
            st.username = String(saved.username || '');
            lang = LANGS[saved.lang] ? saved.lang : lang;
            showLogin();
            message('', tx('wait'));
            post('continue', {code: st.code, username: st.username, token: String(saved.token || ''), lang}).then((res) => {
                // Preview without a running attempt: back to the start screen
                if ('none' === res.state) {
                    store.remove(KEY);
                    showLogin();

                    return;
                }

                if ('error' === res.state) {
                    store.remove(KEY);
                    message('bad', esc(errorText(res, 'noConnection')));

                    return;
                }

                handle(res);
            }).catch(() => message('bad', tx('noConnection')));
        } else {
            showLogin();
        }
    }

    function sectionsHtml(sections) {
        return sections.map((sec, si) => {
            const pts = sec.tasks.reduce((s, t) => s + t.points, 0);
            const one = sec.tasks.some((t) => ['table', 'points', 'angles', 'symmetry', 'formula'].includes(t.a.type));

            return `
                <section class="st-section">
                    <h3><span class="st-letter">${String.fromCharCode(65 + si)}</span>${esc(sec.title)}<span class="st-pts" data-sec="${si}">${tx('pts', pts)}</span></h3>
                    <p class="st-instr">${esc(sec.instruction)}</p>
                    <ol class="st-tasks${one ? ' st-one' : ''}">${sec.tasks.map((t, ti) => taskHtml(t, ti)).join('')}</ol>
                </section>`;
        }).join('');
    }

    // Put saved answers back into the inputs (before the boards are mounted)
    function fillInputs(root, answers) {
        root.querySelectorAll('input[data-k]').forEach((inp) => {
            const v = answers ? answers[inp.dataset.k] : undefined;

            if (undefined === v || null === v) {
                return;
            }

            if (inp.dataset.json) {
                inp.value = Array.isArray(v) ? JSON.stringify(v) : '';
            } else if (inp.dataset.sym && !Array.isArray(v)) {
                inp.value = JSON.stringify([v.z || null, [], v.axes || [], !!v.none]);
            } else if (inp.dataset.pts) {
                inp.value = JSON.stringify(v);
            } else if (inp.dataset.part) {
                inp.value = v[inp.dataset.part] ?? '';
            } else if (undefined !== inp.dataset.col) {
                inp.value = v[inp.dataset.col] ?? '';
            } else {
                inp.value = 'object' === typeof v ? '' : v;
            }
        });
    }

    // GeoGebra constructions of the tasks, by task id
    function ggbSnapshots(root, previous) {
        const out = Object.assign({}, previous || {});

        root.querySelectorAll('li[data-task] .st-ggb').forEach((el) => {
            const file = el.stBoard && el.stBoard.snapshot ? el.stBoard.snapshot() : null;

            if (file) {
                out[el.closest('li[data-task]').dataset.task] = file;
            }
        });

        return out;
    }

    // Constructions to restore, set before mountBoards()
    function setRestore(root, files) {
        root.querySelectorAll('li[data-task] .st-ggb').forEach((el) => {
            const file = files ? files[el.closest('li[data-task]').dataset.task] : null;

            if (file) {
                el.stRestore = file;
            }
        });
    }

    // Read all answers from the inputs
    function collectAnswers(root) {
        const answers = {};

        root.querySelectorAll('input[data-k]').forEach((inp) => {
            const k = inp.dataset.k;

            if (inp.dataset.part) {
                answers[k] = Object.assign({}, answers[k] || {}, {[inp.dataset.part]: inp.value});
            } else if (undefined !== inp.dataset.col) {
                answers[k] = Object.assign({}, answers[k] || {}, {[inp.dataset.col]: inp.value});
            } else {
                answers[k] = inputValue(inp);
            }
        });

        return answers;
    }

    /* ---------- Practice mode: no code, nothing stored, explained solutions ---------- */

    function initPractice(root) {
        let cfg;

        try {
            cfg = JSON.parse(root.dataset.schoolTestPractice);
        } catch (e) {
            return;
        }

        let clock = null;
        let deadline = 0;
        let busy = false;
        let finished = false;
        // Look of the practice element: «Mathe-Mission»
        root.classList.add('st-space');
        // The round of this tab: tasks, answers, constructions, check results (sessionStorage)
        const KEY = 'st-practice:' + cfg.element;
        let state = null;
        let persistTimer = null;

        const persist = () => {
            clearTimeout(persistTimer);

            if (!state) {
                return;
            }

            if (!finished) {
                state.answers = collectAnswers(root);
            }

            state.ggb = ggbSnapshots(root, state.ggb);
            store.set(KEY, state);
        };

        const forget = () => {
            clearTimeout(persistTimer);
            state = null;
            store.remove(KEY);
        };

        const post = async (action, data) => {
            const res = await fetch(cfg.urls[action], {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                credentials: 'same-origin',
                body: JSON.stringify(Object.assign({element: cfg.element}, data)),
            });

            return res.json();
        };

        const msg = (cls, text) => {
            const m = root.querySelector('.st-msg');

            if (m) {
                m.className = 'st-msg ' + cls;
                m.innerHTML = text;
            }
        };

        const stop = () => {
            clearInterval(clock);
            clock = null;
        };

        // Test types that can be practised, with their topics (labels in all languages, from the server)
        const types = Array.isArray(cfg.types) ? cfg.types : [];
        const DIFFS = ['easy', 'medium', 'hard'];
        const L = (labels) => (labels && (labels[lang] || labels.de)) || '';
        const typeOf = (alias) => types.find((x) => x.alias === alias);

        // Main areas (Arithmetik, Algebra, Geometrie, MINT) that have at least one type, in this order
        const MAINS = ['arithmetik', 'algebra', 'geometrie', 'mint'];
        const typesOf = (main) => types.filter((x) => x.area === main);
        const usable = MAINS.filter((m) => typesOf(m).length);

        // Current choice, kept while the page is open. A single area or type is preselected.
        const choice = {main: 1 === usable.length ? usable[0] : '', type: 1 === types.length ? types[0].alias : '', topic: '', difficulty: 'medium', variant: ''};

        const topicsOf = (type) => Object.entries((type && type.topics) || {});

        const label = () => {
            const type = typeOf(choice.type);
            const topic = type && type.topics ? type.topics[choice.topic] : null;

            const variant = type && type.variants ? type.variants[choice.variant] : null;

            return [topic ? L(topic) : L(type && type.labels), variant ? L(variant) : '', type && false === type.difficulty ? '' : tx(choice.difficulty)].filter(Boolean).join(' · ');
        };

        const optionButtons = (items, attr, current) => items.map(([value, text]) => `<button type="button" class="st-opt${value === current ? ' on' : ''}" data-${attr}="${esc(value)}" aria-pressed="${value === current}">${esc(text)}</button>`).join('');

        // The main areas, always visible on the choice screen
        const mainNav = () => `<nav class="st-mainnav" aria-label="${tx('chooseMain')}">${MAINS.map((m) => {
            const on = m === choice.main;
            const off = !typesOf(m).length;

            return `<button type="button" class="st-opt st-main st-main-${m}${on ? ' on' : ''}" data-main="${m}" aria-pressed="${on}"${off ? ' disabled' : ''}>${ICON[m]}<span class="st-main-name">${tx('main_' + m)}</span><span class="st-main-sub">${tx('sub_' + m)}</span></button>`;
        }).join('')}</nav>`;

        const bindMainNav = () => root.querySelectorAll('[data-main]').forEach((b) => b.addEventListener('click', () => {
            if (choice.main !== b.dataset.main) {
                choice.main = b.dataset.main;
                choice.type = '';
                choice.topic = '';
            }

            showStart();
        }));

        function showStart() {
            stop();

            // One type in the area: preselected
            if (choice.main && !typeOf(choice.type) && 1 === typesOf(choice.main).length) {
                choice.type = typesOf(choice.main)[0].alias;
            }

            const type = typeOf(choice.type);
            const topics = topicsOf(type);

            if (type && topics.length && !type.topics[choice.topic]) {
                choice.topic = topics[0][0];
            }

            // A further choice (powers of ten: exponents), the first one preselected
            const variants = Object.entries((type && type.variants) || {});

            if (variants.length && !type.variants[choice.variant]) {
                choice.variant = variants[0][0];
            }

            root.innerHTML = `
                <div class="st-card st-practice">
                    <div class="st-topbar">${langPicker()}<span class="st-stars">${ICON.star}${1 === stars.get() ? tx('starsOne') : tx('stars', stars.get())}</span></div>
                    <div class="st-hero"><h2>${tx('missionTitle')}</h2><p class="st-intro">${tx('practiceIntro2')}</p></div>
                    ${mainNav()}
                    <div class="st-choose">
                        ${choice.main ? `
                        <div class="st-chooselabel">${tx('chooseType')}</div>
                        <div class="st-options" role="group" aria-label="${tx('chooseType')}">${optionButtons(typesOf(choice.main).map((x) => [x.alias, L(x.labels)]), 'type', choice.type)}</div>` : ''}
                        ${type && topics.length ? `
                        <div class="st-chooselabel">${tx('chooseArea')}</div>
                        <div class="st-options" role="group" aria-label="${tx('chooseArea')}">${optionButtons(topics.map(([k, v]) => [k, L(v)]), 'topic', choice.topic)}</div>` : ''}
                        ${variants.length ? `
                        <div class="st-chooselabel">${esc(L(type.variantLabel) || tx('variant'))}</div>
                        <div class="st-options" role="group" aria-label="${esc(L(type.variantLabel) || tx('variant'))}">${optionButtons(variants.map(([k, v]) => [k, L(v)]), 'variant', choice.variant)}</div>` : ''}
                        ${type && false !== type.difficulty ? `
                        <div class="st-chooselabel">${tx('chooseLevel')}</div>
                        <div class="st-options" role="group" aria-label="${tx('chooseLevel')}">${optionButtons(DIFFS.map((d) => [d, tx(d)]), 'diff', choice.difficulty)}</div>` : ''}
                    </div>
                    ${type ? `<div class="st-row"><button type="button" class="st-btn st-launch" data-act="new">${ICON.rocket}${tx('missionStart')}</button></div>` : ''}
                    <div class="st-msg" aria-live="polite"></div>
                </div>`;
            root.lang = lang;
            bindPicker(root, showStart);
            bindMainNav();
            root.querySelectorAll('[data-type]').forEach((b) => b.addEventListener('click', () => {
                choice.type = b.dataset.type;
                choice.topic = '';
                showStart();
            }));
            root.querySelectorAll('[data-topic]').forEach((b) => b.addEventListener('click', () => {
                choice.topic = b.dataset.topic;
                showStart();
            }));
            root.querySelectorAll('[data-variant]').forEach((b) => b.addEventListener('click', () => {
                choice.variant = b.dataset.variant;
                showStart();
            }));
            root.querySelectorAll('[data-diff]').forEach((b) => b.addEventListener('click', () => {
                choice.difficulty = b.dataset.diff;
                showStart();
            }));
            root.querySelector('[data-act="new"]')?.addEventListener('click', start);
        }

        async function start() {
            msg('', tx('generating'));

            try {
                const res = await post('new', {lang, type: choice.type, topic: choice.topic, difficulty: choice.difficulty, variant: choice.variant});

                if ('running' !== res.state) {
                    msg('bad', esc(errorText(res, 'practiceError')));

                    return;
                }

                showTasks(res);
            } catch (e) {
                msg('bad', tx('noConnection'));
            }
        }

        function showTasks(res, saved = null) {
            const main = (typeOf((saved && saved.choice && saved.choice.type) || choice.type) || {}).area || '';
            const total = res.sections.reduce((s, sec) => s + sec.tasks.reduce((a, t) => a + t.points, 0), 0);
            const timed = null !== res.remaining && undefined !== res.remaining;
            root.innerHTML = `
                <div class="st-test st-practice">
                    <div class="st-head">
                        <div>${main ? `<p class="st-kicker">${tx('main_' + main)} · ${tx('sub_' + main)}</p>` : ''}<h2>${esc(label())}</h2><div class="st-headpts">${tx('points', total)}${timed ? ` · ${tx('minutes', res.timeLimit)}` : ''}</div></div>
                        <div class="st-status">${timed ? '<div class="st-clock" role="timer"></div>' : ''}<div class="st-result"></div><button type="button" class="st-link" data-act="choose">${tx('otherChoice')}</button></div>
                    </div>
                    <div class="st-progress"><div class="st-track" role="progressbar" aria-label="${tx('progress')}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span class="st-fill"></span><span class="st-rocket">${ICON.rocket}</span></div><span class="st-count"></span><span class="st-roundstars" title="${tx('starsRound')}">${ICON.star}<span>+0</span></span></div>
                    <p class="st-tryhint">${tx('tryHint')}</p>
                    ${sectionsHtml(res.sections)}
                    <div class="st-submit">
                        <div class="st-row">
                            <span class="st-landing" aria-live="polite"></span>
                            <button type="button" class="st-btn" data-act="check">${tx('checkAll')}</button>
                            <button type="button" class="st-btn st-btn2" data-act="again" hidden>${tx('again')}</button>
                            <button type="button" class="st-link" data-act="choose">${tx('otherChoice')}</button>
                        </div>
                    </div>
                    <div class="st-msg" aria-live="polite"></div>
                </div>`;
            finished = false;
            state = saved || {round: res.round, choice: Object.assign({}, choice), lang, res, answers: {}, ggb: {}, tried: {}, result: null, deadline: 0};

            if (saved) {
                fillInputs(root, saved.answers);
                setRestore(root, saved.ggb);
            }

            mountBoards(root);
            root.querySelectorAll('input[data-k]').forEach((inp) => inp.addEventListener('keydown', (e) => {
                if ('Enter' === e.key) {
                    e.preventDefault();
                    const all = [...root.querySelectorAll('input[data-k]:not([type="hidden"])')];
                    const next = all[all.indexOf(inp) + 1];

                    if (next) {
                        next.focus();
                    }
                }

                if ('/' === e.key && 'n' === inp.dataset.part) {
                    e.preventDefault();
                    inp.parentNode.querySelector('[data-part="d"]')?.focus();
                }
            }));
            // Check a single task: right or wrong per field, no solution
            root.querySelectorAll('li[data-task]').forEach((li) => {
                li.querySelector('.st-body').insertAdjacentHTML('beforeend', `<div class="st-tryrow"><button type="button" class="st-btn st-btn2 st-trybtn" data-try="${esc(li.dataset.task)}">${tx('tryBtn')}</button><span class="st-tryfb" aria-live="polite"></span></div>`);
            });
            root.querySelectorAll('[data-try]').forEach((b) => b.addEventListener('click', () => tryTask(b.dataset.try)));
            root.querySelector('[data-act="check"]').addEventListener('click', check);
            root.querySelector('[data-act="again"]').addEventListener('click', start);
            root.querySelectorAll('[data-act="choose"]').forEach((b) => b.addEventListener('click', () => {
                forget();
                showStart();
            }));
            if (!saved) {
                root.querySelector('input[data-k]:not([type="hidden"])')?.focus({preventScroll: true});
            }

            stop();

            if (saved && saved.result) {
                // Already evaluated before the reload: solutions, everything locked
                showResult(saved.result, true);

                return;
            }

            Object.entries(state.tried || {}).forEach(([id, r]) => {
                const li = root.querySelector(`li[data-task="${id}"]`);

                if (li) {
                    showTry(li, r);
                }
            });
            persist();
            progress();

            if (timed) {
                // The clock goes on across a reload
                state.deadline = state.deadline || Date.now() + res.remaining * 1000;
                deadline = state.deadline;
                persist();
                const tick = () => {
                    const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
                    const el = root.querySelector('.st-clock');

                    if (el) {
                        el.textContent = tx('remaining', `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`);
                        el.className = 'st-clock' + (left <= 60 ? ' bad' : left <= 300 ? ' warn' : '');
                    }

                    if (left <= 0) {
                        stop();
                        msg('warn', tx('timeUp'));
                        check();
                    }
                };
                tick();
                clock = setInterval(tick, 1000);
            }
        }

        // Input boxes of a task that can be marked per field
        const fieldBox = (li, inp) => inp.closest('.st-cbox') || inp.closest('td.st-kin') || inp.closest('.st-trow') || inp.closest('label.st-angin') || inp.closest('label') || inp.closest('td');

        function clearTry(li) {
            if (state && state.tried) {
                delete state.tried[li.dataset.task];
            }

            li.classList.remove('st-try-ok', 'st-try-bad');
            li.querySelectorAll('.st-trymark').forEach((el) => el.classList.remove('st-trymark', 'st-cell-ok', 'st-cell-bad'));
            li.querySelectorAll('.st-trynote').forEach((el) => el.remove());
            const fb = li.querySelector('.st-tryfb');

            if (fb) {
                fb.innerHTML = '';
            }
        }

        // Rocket bar: tasks with an answer; stars: tasks checked right
        function progress() {
            const tasks = [...root.querySelectorAll('li[data-task]')];
            const done = tasks.filter((li) => [...li.querySelectorAll('input[data-k]')].some(isFilled)).length;
            const right = tasks.filter((li) => li.classList.contains('st-try-ok') || li.classList.contains('st-ok')).length;
            const pct = tasks.length ? Math.round(100 * done / tasks.length) : 0;
            const track = root.querySelector('.st-track');

            if (!track) {
                return;
            }

            track.setAttribute('aria-valuenow', String(pct));
            track.style.setProperty('--st-p', pct + '%');
            root.querySelector('.st-count').textContent = `${done} / ${tasks.length}`;
            root.querySelector('.st-roundstars span').textContent = '+' + right;
            const left = tasks.length - done;
            root.querySelector('.st-landing').innerHTML = finished ? tx('landedDone') : (0 === left ? tx('landed') : (1 === left ? tx('landingOne') : tx('landing', left)));
        }

        // The server no longer has the round (session over): only a new practice helps
        function expired(res) {
            if (res && 'expired' === res.error) {
                stop();
                forget();
                root.querySelectorAll('[data-try], [data-act="check"]').forEach((b) => {
                    b.hidden = true;
                });
                root.querySelector('[data-act="again"]').hidden = false;
            }
        }

        async function tryTask(id) {
            const li = root.querySelector(`li[data-task="${id}"]`);

            if (!li || busy || finished) {
                return;
            }

            busy = true;
            const btn = li.querySelector('[data-try]');
            btn.disabled = true;

            try {
                const res = await post('try', {answers: collectAnswers(root), task: id, lang, round: state ? state.round : ''});

                if ('tried' !== res.state) {
                    expired(res);
                    msg('bad', esc(errorText(res, 'checkError')));

                    return;
                }

                showTry(li, res);
            } catch (e) {
                msg('bad', tx('noConnection'));
            } finally {
                busy = false;
                btn.disabled = finished;
            }
        }

        function showTry(li, r) {
            clearTry(li);
            const ok = r.points === r.max;
            const fields = li.classList.contains('st-wide') && !li.classList.contains('st-geo') && !li.classList.contains('st-sort');
            let head;

            if (fields) {
                li.querySelectorAll('input[data-col]').forEach((inp) => {
                    const col = inp.dataset.col;

                    if (undefined === r.correct[col]) {
                        return;
                    }

                    const box = fieldBox(li, inp);

                    if (box && !box.classList.contains('st-trymark')) {
                        box.classList.add('st-trymark', r.correct[col] ? 'st-cell-ok' : 'st-cell-bad');

                        if (!r.correct[col] && r.notes && r.notes[col]) {
                            box.insertAdjacentHTML('beforeend', `<div class="st-trynote st-note">${noteText(r.notes[col])}</div>`);
                        }
                    }
                });
                head = ok ? tx('right') : `${tx('fieldsRight', r.points, r.max)} ${tx('tryAgain')}`;
            } else if (li.classList.contains('st-sort')) {
                head = ok ? tx('right') : `${null === jsonValue(li.querySelector('input[data-json]')) ? tx('sortUntouched') : tx('pairsRight', r.points, r.max)} ${tx('tryAgain')}`;
            } else if (li.classList.contains('st-sym')) {
                head = ok ? tx('right') : `${tx(r.correct[0] ? 'symAxesOk' : 'symAxesBad')} ${tx(r.correct[1] ? 'symCenterOk' : 'symCenterBad')} ${tx('tryAgain')}`;
            } else if (li.classList.contains('st-tri')) {
                const last = r.correct.length - 1;
                const list = (r.given || []).map((g, i) => `${g.label} = ${fmtNum(g.v)}${g.unit} ${r.correct[i] ? '✓' : '✗'}${null === g.yours || r.correct[i] ? '' : ` (${tx('yours', fmtNum(g.yours) + g.unit)})`}`).join(', ');
                head = ok ? tx('right') : `${tx('measuresRight', r.correct.slice(0, last).filter(Boolean).length, last)} ${list}. ${tx(r.correct[last] ? 'sidesOk' : 'sidesBad')} ${tx('tryAgain')}`;
            } else if (li.classList.contains('st-geo')) {
                const ggb = li.querySelector('.st-ggb');
                const m = ggb ? r.correct.length - 1 : r.correct.length;
                const right = ggb ? `${tx('pointsRight', r.correct.slice(0, m).filter(Boolean).length, m)} ${tx(r.correct[m] ? 'edgesOk' : 'edgesBad')}` : tx('pointsRight', r.points, r.max);
                head = ok ? tx('right') : `${right}${r.wrongDir ? ' ' + tx('wrongDir') : ''} ${tx('tryAgain')}`;
            } else {
                head = ok ? tx('right') : `${tx('tryWrong')} ${tx('tryAgain')}`;
            }

            li.classList.add(ok ? 'st-try-ok' : 'st-try-bad');
            li.querySelector('.st-tryfb').innerHTML = head;
            progress();

            if (state) {
                state.tried = state.tried || {};
                state.tried[li.dataset.task] = r;
                persist();
            }
        }

        async function check() {
            if (busy || finished) {
                return;
            }

            busy = true;
            stop();

            try {
                persist();
                const res = await post('check', {answers: collectAnswers(root), lang, round: state ? state.round : ''});

                if ('checked' !== res.state) {
                    expired(res);
                    msg('bad', esc(errorText(res, 'checkError')));

                    return;
                }

                showResult(res);
            } catch (e) {
                msg('bad', tx('noConnection'));
            } finally {
                busy = false;
            }
        }

        function showResult(res, restored = false) {
            // Final: solutions are shown, nothing can be changed any more
            finished = true;

            if (state) {
                state.result = res;
                state.tried = {};
                persist();
            }

            root.querySelectorAll('li[data-task]').forEach((li) => {
                clearTry(li);
                li.querySelector('.st-tryrow')?.remove();
                li.querySelectorAll('button:not([data-help-lines])').forEach((b) => {
                    b.disabled = true;
                });
            });
            root.querySelectorAll('input[data-k], .st-tfields input, .st-tfields textarea').forEach((inp) => {
                inp.disabled = true;
            });
            root.querySelector('.st-tryhint')?.remove();

            Object.entries(res.tasks).forEach(([k, r]) => {
                const li = root.querySelector(`[data-task="${k}"]`);

                if (!li) {
                    return;
                }

                const ok = r.points === r.max;
                li.classList.add(ok ? 'st-ok' : 'st-bad');

                // Table: mark each cell, show the solution under wrong ones
                Object.entries(li.classList.contains('st-ang') || li.classList.contains('st-terms') || li.classList.contains('st-cloze') ? {} : r.cells || {}).forEach(([col, show]) => {
                    const inp = li.querySelector(`input[data-col="${col}"]`);

                    if (!inp) {
                        return;
                    }

                    const td = inp.closest('td');
                    td.classList.add(r.correct[col] ? 'st-cell-ok' : 'st-cell-bad');

                    if (!r.correct[col]) {
                        td.insertAdjacentHTML('beforeend', `<div class="st-sol">${show}</div>`);
                    }
                });

                let head;

                if (li.classList.contains('st-ang')) {
                    // Sketch with the solution, every field marked, solution next to the wrong ones
                    const fig = li.querySelector('.st-angfig');

                    if (fig && r.svg) {
                        fig.innerHTML = r.svg;
                    }

                    li.querySelectorAll('input[data-col]').forEach((inp) => {
                        const col = inp.dataset.col;
                        const label = inp.closest('label');
                        label.classList.add(r.correct[col] ? 'st-cell-ok' : 'st-cell-bad');

                        if (!r.correct[col] && r.cells && r.cells[col]) {
                            label.insertAdjacentHTML('beforeend', `<span class="st-sol">${r.cells[col]}</span>`);
                        }
                    });
                    head = ok ? tx('right') : tx('fieldsRight', r.points, r.max);
                } else if (li.classList.contains('st-terms')) {
                    // Every field marked, the solution and a note on the form next to wrong ones
                    li.querySelectorAll('.st-choice button, .st-key').forEach((b) => {
                        b.disabled = true;
                    });
                    li.querySelectorAll('input[data-col]').forEach((inp) => {
                        const col = inp.dataset.col;
                        const box = inp.closest('td.st-kin') || inp.closest('.st-trow');
                        box.classList.add(r.correct[col] ? 'st-cell-ok' : 'st-cell-bad');

                        if (!r.correct[col]) {
                            const note = r.notes && r.notes[col] ? ` <span class="st-note">${noteText(r.notes[col])}</span>` : '';
                            box.insertAdjacentHTML('beforeend', `<div class="st-sol">${r.cells && r.cells[col] ? r.cells[col] : ''}${note}</div>`);
                        }
                    });
                    head = ok ? tx('right') : tx('fieldsRight', r.points, r.max);
                } else if (li.classList.contains('st-cloze')) {
                    // Every box marked, the solution next to the wrong ones
                    li.querySelectorAll('input[data-col]').forEach((inp) => {
                        const col = inp.dataset.col;
                        const box = inp.closest('.st-cbox');
                        box.classList.add(r.correct[col] ? 'st-cell-ok' : 'st-cell-bad');

                        if (!r.correct[col] && r.cells && undefined !== r.cells[col]) {
                            box.insertAdjacentHTML('beforeend', `<span class="st-csol">${r.cells[col]}</span>`);
                        }
                    });
                    head = ok ? tx('right') : tx('fieldsRight', r.points, r.max);
                } else if (li.classList.contains('st-sort')) {
                    // Neighbouring pairs marked, the right order below
                    const order = jsonValue(li.querySelector('input[data-json]'));
                    li.querySelectorAll('.st-scard').forEach((card, n) => {
                        if (null !== order && n > 0) {
                            card.classList.add(r.correct[n - 1] ? 'st-pair-ok' : 'st-pair-bad');
                        }
                    });
                    head = ok ? tx('right') : `${null === order ? tx('sortUntouched') : tx('pairsRight', r.points, r.max)} ${tx('sortSolution')}<br>`;
                } else if (li.classList.contains('st-sym')) {
                    // Symmetry: the axes and the centre drawn in green
                    li.querySelector('.st-board')?.stBoard?.showResult([], r.correct, r.sym);
                    head = ok ? tx('right') : `${tx(r.correct[0] ? 'symAxesOk' : 'symAxesBad')} ${tx(r.correct[1] ? 'symCenterOk' : 'symCenterBad')} ${tx('symSolution')}`;
                } else if (li.classList.contains('st-tri')) {
                    // Triangle: every given measure with the student's value, then the sides
                    li.querySelector('.st-board')?.stBoard?.showResult([], r.correct, r.shape);
                    const last = r.correct.length - 1;
                    const list = (r.given || []).map((g, i) => `${g.label} = ${fmtNum(g.v)}${g.unit} ${r.correct[i] ? '✓' : '✗'}${null === g.yours || r.correct[i] ? '' : ` (${tx('yours', fmtNum(g.yours) + g.unit)})`}`).join(', ');
                    head = `${tx('measuresRight', r.correct.slice(0, last).filter(Boolean).length, last)} ${list}. ${tx(r.correct[last] ? 'sidesOk' : 'sidesBad')}${ok ? '' : ' ' + tx('solutionTri')}`;
                } else if (li.classList.contains('st-geo')) {
                    li.querySelector('.st-board')?.stBoard?.showResult(r.img || [], r.correct);
                    const ggb = li.querySelector('.st-ggb');
                    const m = (r.img || []).length;
                    // GeoGebra: the last entry is the segments of the image figure
                    const right = ggb && r.correct.length > m ? tx('pointsRight', r.correct.slice(0, m).filter(Boolean).length, m) + ' ' + tx(r.correct[m] ? 'edgesOk' : 'edgesBad') : tx('pointsRight', r.points, r.max);
                    head = ok ? tx('right') : `${right}${r.wrongDir ? ' ' + tx('wrongDir') : ''} ${tx('solutionDashed')}`;
                } else if (li.classList.contains('st-wide')) {
                    head = tx('fieldsRight', r.points, r.max);
                } else {
                    head = ok ? tx('right') : `${tx('solution')}: <b>${r.solution}</b>`;
                }
                li.querySelector('.st-body').insertAdjacentHTML('beforeend', `<div class="st-feedback"><span class="st-fhead">${head}</span> <span class="st-way">${r.way}</span></div>`);
            });

            const pct = res.max ? Math.round(res.points / res.max * 100) : 0;
            root.querySelector('.st-result').innerHTML = `<span class="st-score-small">${tx('scoreSmall', res.points, res.max)}</span>`;
            root.querySelector('[data-act="check"]').hidden = true;
            root.querySelector('[data-act="again"]').hidden = false;
            msg(pct >= 80 ? 'ok' : pct >= 50 ? 'warn' : 'bad', tx('practiceResult', res.points, res.max, pct));

            // One star per task solved completely, counted once per round
            if (state && !state.starsAdded) {
                state.starsAdded = true;
                stars.add(root.querySelectorAll('li.st-ok').length);
                persist();
            }

            progress();

            if (!restored) {
                root.querySelector('.st-msg').scrollIntoView({behavior: 'smooth', block: 'center'});
            }
        }

        // A changed answer is no longer checked; the round is saved in this tab
        root.addEventListener('input', (e) => {
            const li = e.target.closest && e.target.closest('li[data-task]');

            if (li && !finished) {
                clearTry(li);
                progress();
            }

            if (state && !finished) {
                clearTimeout(persistTimer);
                persistTimer = setTimeout(persist, 500);
            }
        });
        window.addEventListener('pagehide', () => state && !finished && persist());
        document.addEventListener('visibilitychange', () => 'hidden' === document.visibilityState && state && !finished && persist());

        // Page reloaded: back into the round of this tab
        const saved = store.get(KEY);

        if (saved && saved.round && saved.res && Array.isArray(saved.res.sections)) {
            lang = LANGS[saved.lang] ? saved.lang : lang;
            Object.assign(choice, saved.choice || {});
            showTasks(saved.res, saved);
        } else {
            showStart();
        }
    }
})();
