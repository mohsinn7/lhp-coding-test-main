/** Laravel sets the XSRF-TOKEN cookie on every response; plain `fetch` (unlike axios) doesn't attach it automatically. */
export function csrfHeader(): Record<string, string> {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? { 'X-XSRF-TOKEN': decodeURIComponent(match[1]) } : {};
}
