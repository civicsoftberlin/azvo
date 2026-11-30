import { themeQuartz, iconSetQuartzLight } from 'ag-grid-community';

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
    'E': 'Klausur'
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

export const myTheme = themeQuartz
    .withPart(iconSetQuartzLight)
    .withParams({
        columnBorder: {
            style: "solid",
            color: "transparent",
            width: 0
        },
        fontFamily: "inherit",
        //foregroundColor: "#333333",
        headerBackgroundColor: "inherit",
        headerFontWeight: 400,
        sidePanelBorder: true,
        spacing: 8,
        wrapperBorder: false,
        wrapperBorderRadius: 0
    });
