/**
 * @param {string|URL} url
 * @param {RequestInit} options
 * @returns {Promise<any>}
 */
export async function fetchJson(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            'Accept': 'application/json',
            ...options.headers
        }
    });

    const result = await response.json().catch(() => null);

    if (!response.ok || !result?.success) {
        const fallback = response.ok
            ? 'Server nevrátil očakávanú odpoveď. Skontroluj prihlásenie.'
            : `HTTP ${response.status}`;

        throw new Error(result?.message ?? fallback);
    }

    return result;
}