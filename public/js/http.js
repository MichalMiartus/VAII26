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
            'X-Requested-With': 'XMLHttpRequest',
            ...options.headers
        }
    });

    const result = await response.json().catch(() => null);

    if (!response.ok || !result?.success) {
        throw new Error(result?.message ?? `HTTP ${response.status}`);
    }

    return result;
}