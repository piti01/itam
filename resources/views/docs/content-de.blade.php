{{--
    Nutzerdokumentation – Deutsch. Fließtext in <section id="…"><h2>-Blöcken;
    Inhaltsverzeichnis und Suche werden daraus in docs/show.blade.php gebaut.
    Bewusst einfach gehalten. Hervorhebungsboxen (.doc-box) nur dort, wo etwas
    wirklich wichtig ist.
--}}

<section id="willkommen">
    <h2>Willkommen</h2>
    <p>
        Mit diesem Programm behalten Sie den Überblick über Ihre Geräte und Ihre
        digitalen Zugänge – vom Notebook über den Drucker bis zur Software-Lizenz.
        Sie sehen auf einen Blick, was vorhanden ist, wo es steht und wie lange die
        Garantie noch läuft.
    </p>
    <p>
        Diese Anleitung ist von oben nach unten lesbar, Sie können aber auch einfach
        das <strong>Inhaltsverzeichnis</strong> links benutzen oder oben im Suchfeld
        nach einem Stichwort suchen.
    </p>
    <div class="doc-box doc-box-info">
        <span class="doc-box-label">{{ __('docs.box_info') }}</span>
        <p>
            Was Sie im Menü sehen und tun dürfen, hängt von Ihrer Rolle ab. Manche
            Bereiche (z.&nbsp;B. Benutzer oder Mandanten) sind nur für Administratoren
            sichtbar. Fehlt Ihnen ein Menüpunkt, ist er für Ihre Rolle nicht
            freigeschaltet.
        </p>
    </div>
</section>

<section id="anmelden">
    <h2>Anmelden und abmelden</h2>
    <p>
        Melden Sie sich mit Ihrer E-Mail-Adresse und Ihrem Passwort an. Nach der
        Arbeit melden Sie sich unten links über <strong>Abmelden</strong> wieder ab –
        besonders wichtig an Geräten, die auch andere nutzen.
    </p>
    <p>
        Ihren Namen, Ihre Rolle und Ihren Mandanten sehen Sie jederzeit unten links
        in der Seitenleiste.
    </p>
</section>

<section id="sprache">
    <h2>Sprache umstellen</h2>
    <p>
        Das Programm spricht Deutsch und Englisch. Standardmäßig richtet es sich nach
        der Sprache Ihres Browsers. Möchten Sie eine feste Sprache, stellen Sie diese
        unter <strong>Einstellungen&nbsp;→ Anzeige</strong> ein. Diese persönliche
        Auswahl gilt dann immer, egal an welchem Gerät Sie sich anmelden.
    </p>
</section>

<section id="uebersicht">
    <h2>Die Übersicht (Startseite)</h2>
    <p>
        Nach der Anmeldung landen Sie auf der <strong>Übersicht</strong>. Sie fasst die
        wichtigsten Zahlen zusammen: wie viele Geräte erfasst sind, wie sie sich auf
        die Status verteilen und bei welchen Geräten die Garantie demnächst ausläuft.
        Über die Kacheln kommen Sie direkt in den passenden Bereich.
    </p>
</section>

<section id="geraete">
    <h2>Geräte verwalten</h2>
    <p>
        Unter <strong>Geräte</strong> finden Sie Ihr gesamtes Inventar. Jedes Gerät hat
        unter anderem einen Namen, einen Hersteller, ein Modell, eine Kategorie, einen
        Standort und einen Status (z.&nbsp;B. „in Betrieb“ oder „ausgemustert“).
    </p>
    <p>
        Ein neues Gerät legen Sie über die Schaltfläche <strong>Anlegen</strong> an.
        Zum Ändern klicken Sie eine Zeile in der Liste an. Über das Suchfeld und die
        Filter oberhalb der Liste finden Sie schnell einzelne Geräte.
    </p>
    <div class="doc-box doc-box-tip">
        <span class="doc-box-label">{{ __('docs.box_tip') }}</span>
        <p>
            Jedes Gerät bekommt automatisch eine eindeutige Inventar-Nummer. Diese
            Nummer steht auch auf dem Etikett, das Sie aufkleben können – so ist jedes
            Gerät später eindeutig wiederzufinden.
        </p>
    </div>
</section>

<section id="etiketten">
    <h2>Etiketten drucken</h2>
    <p>
        Unter <strong>Etiketten drucken</strong> erzeugen Sie Aufkleber mit der
        Inventar-Nummer und einem Code zum Scannen. Sie können mehrere Geräte
        markieren und die Etiketten gemeinsam ausdrucken.
    </p>
    <p>
        Passt der Ausdruck nicht sauber auf Ihre Etiketten, prüfen Sie unter
        <strong>Einstellungen&nbsp;→ Etikettendruck</strong> das Format und die
        Auflösung (dpi) Ihres Etikettendruckers.
    </p>
</section>

<section id="virtuelle-assets">
    <h2>Virtuelle Assets und Produkt-Keys</h2>
    <p>
        Nicht alles ist zum Anfassen: Software, Lizenzen und Cloud-Zugänge verwalten
        Sie unter <strong>Virtuelle Assets</strong>. Sie können sie mit den zugehörigen
        Geräten verknüpfen, damit klar ist, wo eine Lizenz eingesetzt wird. Anlegen und
        ändern darf sie, wer Geräte verwalten darf. Löschen können nur Administratoren.
    </p>
    <p>
        Zu einem virtuellen Asset können Sie einen <strong>Produkt-Key</strong>
        (Lizenzschlüssel) hinterlegen. Dieser wird bereits in Ihrem Browser
        verschlüsselt, bevor er gespeichert wird. Lesbar ist er nur für die Person,
        die ihn eingetragen hat – niemand sonst, auch kein Administrator, kann ihn
        einsehen.
    </p>
    <p>
        Zum Anzeigen klicken Sie beim Produkt-Key auf <strong>Anzeigen</strong> und
        geben Ihr Passwort ein. Der Schlüssel wird dann nur für Sie und nur für einen
        Moment sichtbar.
    </p>
    <div class="doc-box doc-box-warn">
        <span class="doc-box-label">{{ __('docs.box_warning') }}</span>
        <p>
            Ihre Produkt-Keys sind mit Ihrem Passwort geschützt. Wenn Ihr Passwort
            zurückgesetzt wird (etwa weil Sie es vergessen haben), lassen sich die
            gespeicherten Produkt-Keys <strong>nicht mehr entschlüsseln</strong> und
            sind verloren. Bewahren Sie wichtige Lizenzschlüssel deshalb zusätzlich an
            einem sicheren Ort auf.
        </p>
    </div>
    <p>
        Ändern Sie Ihr Passwort <em>selbst</em> (bei bekanntem alten Passwort), bleiben
        die Keys erhalten – sie werden dabei automatisch im Browser auf das neue
        Passwort umgestellt. Warten Sie dafür, bis das Speichern abgeschlossen ist, und
        verlassen Sie die Seite nicht vorzeitig. Auf allen anderen Geräten werden Sie
        dabei abgemeldet.
    </p>
</section>

<section id="veraltete-geraete">
    <h2>Veraltete Geräte und Garantie</h2>
    <p>
        Die Seite <strong>Veraltete Geräte</strong> zeigt, worum Sie sich bald kümmern
        sollten: Geräte, deren Garantie in den nächsten Wochen ausläuft oder schon
        abgelaufen ist, sowie ausgemusterte Geräte. So sehen Sie rechtzeitig, wo ein
        Austausch oder eine Verlängerung ansteht.
    </p>
    <p>
        Das <strong>Garantieende</strong> müssen Sie nicht selbst eintragen. Es wird
        automatisch aus dem Kaufdatum und der gewählten Garantieform berechnet. In den
        Gerätedetails sehen Sie oben eine Markierung, ob die Garantie gültig ist, bald
        ausläuft oder abgelaufen ist.
    </p>
    <div class="doc-box doc-box-info">
        <span class="doc-box-label">{{ __('docs.box_info') }}</span>
        <p>
            Fehlt bei einem Gerät das Garantieende, liegt meist kein Kaufdatum oder
            keine Garantieform mit hinterlegter Dauer vor. Ergänzen Sie beides, wird
            der Wert automatisch berechnet.
        </p>
    </div>
</section>

<section id="stammdaten">
    <h2>Stammdaten: Kategorien, Standorte, Garantieformen, Vorlagen</h2>
    <p>
        Stammdaten sind die immer wiederkehrenden Bausteine, aus denen Sie Geräte
        zusammensetzen. Sie pflegen sie an einer Stelle und wählen sie beim Gerät nur
        noch aus:
    </p>
    <ul>
        <li><strong>Kategorien</strong> – die Art des Geräts (z.&nbsp;B. Notebook, Monitor, Drucker).</li>
        <li><strong>Standorte</strong> – wo ein Gerät steht (z.&nbsp;B. Raum, Gebäude, Adresse).</li>
        <li><strong>Garantieformen</strong> – bestimmen mit ihrer Dauer, wann die Garantie endet.</li>
        <li><strong>Vorlagen</strong> – füllen häufige Angaben beim Anlegen automatisch vor.</li>
    </ul>
    <div class="doc-box doc-box-tip">
        <span class="doc-box-label">{{ __('docs.box_tip') }}</span>
        <p>
            Manche Stammdaten sind <strong>global</strong> und werden zentral vom
            System-Administrator gepflegt – sie stehen allen zur Verfügung, lassen sich
            aber nur von dort ändern. Eigene Einträge können Sie zusätzlich für Ihren
            Mandanten anlegen.
        </p>
    </div>
</section>

<section id="benutzer">
    <h2>Benutzer und Rollen</h2>
    <p>
        Administratoren verwalten unter <strong>Benutzer</strong>, wer sich anmelden
        darf und welche Rolle jede Person hat. Die Rolle entscheidet, welche Bereiche
        sichtbar sind und was jemand ändern darf.
    </p>
    <div class="doc-box doc-box-warn">
        <span class="doc-box-label">{{ __('docs.box_warning') }}</span>
        <p>
            Wird das Passwort eines Benutzers von einem Administrator zurückgesetzt,
            gehen dessen persönlich verschlüsselte Produkt-Keys verloren (siehe
            Abschnitt „Virtuelle Assets und Produkt-Keys“). Setzen Sie ein Passwort
            also nur zurück, wenn es sich nicht vermeiden lässt.
        </p>
    </div>
</section>

<section id="mandanten">
    <h2>Mandanten</h2>
    <p>
        Ein <strong>Mandant</strong> ist eine abgegrenzte Organisation innerhalb des
        Programms – zum Beispiel ein Standort oder ein Kunde. Jeder Mandant sieht nur
        seine eigenen Geräte und Benutzer. Das Anlegen und Verwalten von Mandanten ist
        System-Administratoren vorbehalten. Ist ein Mandant nicht mehr aktiv, können
        sich seine Benutzer nicht anmelden.
    </p>
</section>

<section id="rechtstexte">
    <h2>Impressum und Datenschutz</h2>
    <p>
        <strong>Impressum</strong> und <strong>Datenschutzerklärung</strong> erreichen
        Sie jederzeit unten in der Seitenleiste. Administratoren können die Texte unter
        <strong>Rechtstexte</strong> bearbeiten – jeweils getrennt für Deutsch und
        Englisch.
    </p>
</section>

<section id="einstellungen">
    <h2>Persönliche Einstellungen</h2>
    <p>
        Unter <strong>Einstellungen</strong> (unten links) passen Sie das Programm an
        sich an:
    </p>
    <ul>
        <li><strong>Etikettendruck</strong> – Standardformat und Auflösung Ihres Druckers.</li>
        <li><strong>Geräte</strong> – welcher Status bei neuen Geräten vorgeschlagen wird.</li>
        <li><strong>Anzeige</strong> – Ihre bevorzugte Sprache.</li>
        <li><strong>Passwort</strong> – Ihr Anmeldepasswort ändern.</li>
    </ul>
    <div class="doc-box doc-box-info">
        <span class="doc-box-label">{{ __('docs.box_info') }}</span>
        <p>
            Wählen Sie ein neues Passwort, das Sie sich gut merken können. Ein
            sicheres, aber vergessenes Passwort lässt sich nur zurücksetzen – und dabei
            gehen verschlüsselte Produkt-Keys verloren.
        </p>
    </div>
</section>

<section id="tastatur">
    <h2>Bedienung mit der Tastatur</h2>
    <p>Alles lässt sich auch ohne Maus bedienen:</p>
    <ul>
        <li><strong>Tabulator</strong> springt zum nächsten Element, mit <strong>Umschalt</strong> zurück. Der erste Druck bietet „Zum Inhalt springen“ an.</li>
        <li><strong>Enter</strong> öffnet einen Eintrag oder löst eine Schaltfläche aus.</li>
        <li><strong>Pfeiltasten</strong> wählen in Listen und Vorschlägen, <strong>Escape</strong> schließt sie.</li>
        <li>Haben Sie einen Filter mit der Tastatur gewählt, bestätigen Sie ihn mit <strong>Filtern</strong> oder <strong>Suchen</strong>.</li>
    </ul>
</section>

<section id="hilfe">
    <h2>Noch Fragen?</h2>
    <p>
        Nutzen Sie das Suchfeld oben, um schnell zum passenden Abschnitt zu springen –
        es findet auch Wortteile. Kommen Sie nicht weiter, wenden Sie sich an die
        Administratorin oder den Administrator Ihres Mandanten.
    </p>
</section>
