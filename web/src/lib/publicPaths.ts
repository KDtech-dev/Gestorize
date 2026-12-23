const PUBLIC_PATHS = ['/login', '/recuperar-senha'];

export const isPublicPath = (pathname: string) => PUBLIC_PATHS.includes(pathname);
