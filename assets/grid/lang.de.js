import { colorSchemeDark, themeQuartz, iconSetQuartzLight } from 'ag-grid-community';

export const localeText = {
    noRowsToShow: 'Keine Daten vorhanden',
    noMatchingRows: 'Keine Daten vorhanden',
    loadingOoo: 'Laden...',
    filterOoo: 'Filter...',
    applyFilter: 'Filter anwenden',
    resetFilter: 'Filter zurücksetzen',
    equals: 'gleich',
    notEqual: 'ungleich',
    contains: 'enthält',
    notContains: 'enthält nicht',
    startsWith: 'beginnt mit',
    endsWith: 'endet mit',
    pageSizeSelectorLabel: 'Zeilen pro Seite:',
    page: 'Seite',
    of: 'von',
    next: 'Nächste',
    previous: 'Vorherige',
    first: 'Erste',
    last: 'Letzte',
    to: 'bis',
    blank: 'leer',
    notBlank: 'nicht leer',
    before: 'vor',
    after: 'nach',
    lessThan: 'weniger als',
    greaterThan: 'größer als',
    lessThanOrEqual: 'weniger als oder gleich',
    greaterThanOrEqual: 'größer als oder gleich',
    inRange: 'zwischen',
    inRangeStart: 'Von',
    inRangeEnd: 'Bis',
    selectAll: '(Alles auswählen)',
    selectAllSearchResults: '(Alle Suchergebnisse auswählen)',
    addCurrentSelectionToFilter: 'Aktuelle Auswahl zum Filter hinzufügen',
    searchOoo: 'Suchen...',
    blanks: '(Leer)',
    noMatches: 'Keine Übereinstimmungen',
    typeToSearchOoo: 'Zum Suchen tippen...',
    // Filter Conditions
    andCondition: 'UND',
    orCondition: 'ODER',

    // Filter Buttons
    applyColumnToolPanel: 'Anwenden',
    clearFilter: 'Löschen',
    cancelFilter: 'Abbrechen',
    cancelColumnToolPanel: 'Abbrechen',
    resetColumnToolPanel: 'Zurücksetzen',

    // New Filter Tool Panel
    filterSummaryInactive: 'ist (Alle)',
    filterSummaryContains: 'enthält',
    filterSummaryNotContains: 'enthält nicht',
    filterSummaryTextEquals: 'ist gleich',
    filterSummaryTextNotEqual: 'ist nicht gleich',
    filterSummaryStartsWith: 'beginnt mit',
    filterSummaryEndsWith: 'endet mit',
    filterSummaryBlank: 'ist leer',
    filterSummaryNotBlank: 'ist nicht leer',
    filterSummaryEquals: '=',
    filterSummaryNotEqual: '!=',
    filterSummaryGreaterThan: '>',
    filterSummaryGreaterThanOrEqual: '>=',
    filterSummaryLessThan: '<',
    filterSummaryLessThanOrEqual: '<=',
    filterSummaryInRange: 'zwischen',
    filterSummaryInRangeValues: '(${from}, ${to})',
    filterSummaryTextQuote: '"${variable}"',
    filterSummaryListInactive: 'ist (Alle)',
    filterSummaryListSeparator: ', ',
    filterSummaryCondition: '${operator} ${value}',
    filterSummaryJoin: '${left} ${operator} ${right}',
    filterSummaryListShort: 'ist (${variable})',
    filterSummaryListLong: 'ist (${values}) und ${count} weitere',
    addFilterCard: 'Filter hinzufügen',
    agTextColumnFilterDisplayName: 'Einfacher Filter',
    agNumberColumnFilterDisplayName: 'Einfacher Filter',
    agBigIntColumnFilterDisplayName: 'Einfacher Filter',
    agDateColumnFilterDisplayName: 'Einfacher Filter',
    agSetColumnFilterDisplayName: 'Auswahlfilter',
    agMultiColumnFilterDisplayName: 'Kombifilter',
    addFilterPlaceholder: 'Spalten durchsuchen...',
    // Menu
    moveLeft: 'Nach links verschieben',
    moveRight: 'Nach rechts verschieben',
    moveUp: 'Nach oben verschieben',
    moveDown: 'Nach unten verschieben',
    pinColumn: 'Spalte anheften',
    pinLeft: 'Links anheften',
    pinRight: 'Rechts anheften',
    noPin: 'Nicht anheften',
    pinRow: 'Reihe anheften',
    pinTop: 'Oben anheften',
    pinBottom: 'Unten anheften',
    unpinRow: 'Reihe lösen',
    valueAggregation: 'Wertaggregation',
    noAggregation: 'Keine',
    showValuesAs: 'Werte anzeigen als',
    showValuesAsNone: 'Keine',
    percentOfGrandTotal: '% des Gesamtergebnisses',
    percentOfColumnTotal: '% des Spaltenergebnisses',
    percentOfRowTotal: '% des Zeilenergebnisses',
    percentOfParentRowTotal: '% des übergeordneten Zeilenergebnisses',
    percentOfParentColumnTotal: '% des übergeordneten Spaltenergebnisses',
    percentOfGrandTotalDescription: 'Jeder Wert als Prozentsatz des Gesamtergebnisses der Spalte.',
    percentOfColumnTotalDescription:
        'Jeder Wert als Prozentsatz seines Spaltenergebnisses — jede Spalte ergibt zusammen 100 %.',
    percentOfRowTotalDescription: 'Jeder Wert als Prozentsatz des Zeilenergebnisses über die Pivot-Spalten hinweg.',
    percentOfParentRowTotalDescription: 'Jeder Wert als Prozentsatz seiner übergeordneten Gruppe.',
    percentOfParentColumnTotalDescription: 'Jeder Wert als Prozentsatz seiner übergeordneten Pivot-Spalte.',
    autosizeThisColumn: 'Diese Spalte automatisch anpassen',
    autosizeAllColumns: 'Alle Spalten automatisch anpassen',
    groupBy: 'Nach ${variable} gruppieren',
    ungroupBy: 'Gruppierung nach ${variable} aufheben',
    ungroupAll: 'Alle Gruppierungen aufheben',
    addToValues: 'Füge ${variable} zu Werten hinzu',
    removeFromValues: 'Entferne ${variable} aus Werten',
    addToLabels: 'Füge ${variable} zu Labels hinzu',
    removeFromLabels: 'Entferne ${variable} aus Labels',
    resetColumns: 'Spalten zurücksetzen',
    expandAll: 'Alle Zeilengruppen erweitern',
    collapseAll: 'Alle Zeilengruppen schließen',
    copy: 'Kopieren',
    ctrlC: 'Strg+C',
    ctrlX: 'Strg+X',
    copyWithHeaders: 'Mit Kopfzeilen kopieren',
    copyWithGroupHeaders: 'Mit Gruppenkopfzeilen kopieren',
    cut: 'Ausschneiden',
    paste: 'Einfügen',
    ctrlV: 'Strg+V',
    export: 'Exportieren',
    csvExport: 'CSV-Export',
    excelExport: 'Excel-Export',
    pdfExport: 'PDF-Export',
    columnFilter: 'Spaltenfilter',
    columnChooser: 'Spalten auswählen',
    chooseColumns: 'Spalten auswählen',
    sortAscending: 'Aufsteigend sortieren',
    sortDescending: 'Absteigend sortieren',
    sortAbsoluteAscending: 'Absolut aufsteigend sortieren',
    sortAbsoluteDescending: 'Absolut absteigend sortieren',
    sortUnSort: 'Sortierung aufheben',
    shiftF2: 'Shift+F2',
    toolbarFind: 'Finden',
    toolbarFindPreviousMatch: 'Vorherige Übereinstimmung',
    toolbarFindNextMatch: 'Nächste Übereinstimmung',
    toolbarQuickFilter: 'Filter',
    toolbarInputPlaceholder: '${label}...',
    toolbarMenu: 'Menü',
    january: 'Januar',
    february: 'Februar',
    march: 'März',
    april: 'April',
    may: 'Mai',
    june: 'Juni',
    july: 'Juli',
    august: 'August',
    september: 'September',
    october: 'Oktober',
    november: 'November',
    december: 'Dezember',
    true: 'Ja',
    false: 'Nein',
};

/**
 * Mapping der Untis-Vertretungstypen zu ihren deutschen Bezeichnungen.
 * @type {Record<string, string>}
 */
export const UNTIS_TYPE_TRANSLATIONS = {
    'T': 'verlegt',
    'F': 'verlegt von',
    'W': 'Tausch',
    'S': 'Betreuung',
    'A': 'Sondereinsatz',
    'C': 'Entfall',
    'L': 'Freisetzung',
    'P': 'Teilvertretung',
    'R': 'Raumvertretung',
    'B': 'Pausenaufsichtsvertretung',
    '~': 'Lehrertausch',
    'E': 'Klausur',
    '' : 'Vertretung'
};

/**
 * Natürlicher Comparator für ag-Grid.
 * Sortiert alphanumerische Strings sinnvoll: "10A" kommt nach "7.2", nicht davor.
 *
 * @param {*} valueA
 * @param {*} valueB
 * @returns {number} -1, 0 oder 1
 */
export function naturalComparator(valueA, valueB) {
    // Null/Undefined-Handling: leere Werte immer ans Ende
    if (valueA == null && valueB == null) return 0;
    if (valueA == null) return 1;
    if (valueB == null) return -1;

    // In Strings umwandeln und natürlich vergleichen
    return String(valueA).localeCompare(String(valueB), undefined, {
        numeric: true,         // Zahlen werden numerisch verglichen (10 > 7)
        sensitivity: 'base'    // Case-Insensitive: "7a" == "7A" beim Sortieren
    });
}

/**
 * Gibt die deutsche Übersetzung für einen Untis-Typ-Buchstaben zurück.
 *
 * @param {string} type - Der Buchstabe des Untis-Typs (z.B. 'T', 'W', '~')
 * @returns {string} Die deutsche Übersetzung oder 'Unbekannt', falls der Typ nicht gefunden wurde.
 */
export function getUntisTypeTranslation(type) {
    if (!type || typeof type !== 'string') {
        return '';
    }
    const cleanType = type.trim();
    return UNTIS_TYPE_TRANSLATIONS[cleanType] || '';
}

const themeParams = {
    columnBorder: {
        style: "solid",
        color: "transparent",
        width: 0
    },
    fontFamily: "inherit",
    headerBackgroundColor: "inherit",
    headerFontWeight: 400,
    sidePanelBorder: true,
    spacing: 8,
    wrapperBorder: false,
    wrapperBorderRadius: 0,
    grandTotalRowBorder: { width: 1, color: "#2171b5" },
};

export const myTheme = themeQuartz
    .withPart(iconSetQuartzLight)
    .withParams(themeParams);

export const myDarkTheme = myTheme.withPart(colorSchemeDark)
    .withParams({
        backgroundColor: "#171717",
    });

export function getGridTheme() {
    return document.body.getAttribute('data-bs-theme') === 'dark' ? myDarkTheme : myTheme;
}

export function observeEasyAdminTheme(gridApi) {
    const observer = new MutationObserver(() => {
        gridApi.setGridOption('theme', getGridTheme());
    });
    observer.observe(document.body, {
        attributes: true,
        attributeFilter: ['data-bs-theme'],
    });
}


export class CustomInnerHeader  {
    agParams;
    eGui;
    eText;

    init(agParams) {
        const eGui = (this.eGui = document.createElement('div'));
        eGui.classList.add('customInnerHeader');
        const textNode = document.createElement('span');
        this.eText = textNode;

        textNode.textContent = agParams.displayName;

        if (agParams.icon) {
            const icon = document.createElement('i');
            icon.classList.add('ico', 'ti', `${agParams.icon}`);
            eGui.appendChild(icon);
        }

        eGui.appendChild(textNode);
    }

    getGui() {
        return this.eGui;
    }

    refresh(params) {
        this.eText.textContent = params.displayName;
        return true;
    }
}
