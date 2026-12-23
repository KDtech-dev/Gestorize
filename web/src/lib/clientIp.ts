import { isIP } from 'node:net';

export function trustedClientIp(headers: Headers, headerName = process.env.CLIENT_IP_HEADER) {
  const name = headerName?.trim();
  if (!name) return null;
  const address = headers.get(name)?.split(',').at(-1)?.trim() ?? '';
  return isIP(address) ? address : null;
}
