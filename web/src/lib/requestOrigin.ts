const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

export function isTrustedRequest(method: string, headers: Headers) {
  if (SAFE_METHODS.includes(method.toUpperCase())) return true;

  const site = headers.get('sec-fetch-site');
  if (site) return site === 'same-origin' || site === 'none';

  const origin = headers.get('origin');
  if (!origin) return true;

  try {
    const { host } = new URL(origin);
    return [headers.get('host'), headers.get('x-forwarded-host')].includes(host);
  } catch {
    return false;
  }
}
