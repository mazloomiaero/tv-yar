const STORAGE_KEY = 'tv-yar:technician-viewed-assignments';

function readViewedIds() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];

        return Array.isArray(parsed) ? parsed.map(String) : [];
    } catch {
        return [];
    }
}

function writeViewedIds(ids) {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify([...new Set(ids.map(String))]));
}

export function markAssignmentViewed(assignmentId) {
    if (!assignmentId) {
        return;
    }

    const ids = readViewedIds();
    const key = String(assignmentId);
    if (!ids.includes(key)) {
        ids.push(key);
        writeViewedIds(ids);
    }
}

export function initAssignmentViewState(root = document) {
    const marker = root.querySelector('[data-mark-assignment-viewed]');
    if (marker) {
        markAssignmentViewed(marker.getAttribute('data-mark-assignment-viewed'));
    }

    const viewed = new Set(readViewedIds());

    root.querySelectorAll('[data-assignment-row]').forEach((row) => {
        const id = row.getAttribute('data-assignment-row');
        if (!id) {
            return;
        }

        const isViewed = viewed.has(String(id));
        row.classList.toggle('is-viewed', isViewed);
        row.classList.toggle('is-unviewed', !isViewed);

        const badge = row.querySelector('[data-view-badge]');
        if (badge) {
            badge.hidden = isViewed;
        }
    });
}
