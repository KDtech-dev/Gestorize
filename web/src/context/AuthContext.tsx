'use client';

import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { usePathname, useRouter } from 'next/navigation';
import { apiFetch, unwrap } from '@/lib/api';
import { isPublicPath } from '@/lib/publicPaths';

export type WebUser = {
  id: string;
  name: string;
  email: string;
  role?: string;
  organization_id?: string | null;
  organization_name?: string | null;
  organization?: { name?: string; settings?: Record<string, unknown> | null } | null;
  avatar?: string | null;
  avatar_url?: string | null;
  permissions?: string[];
  desconto_maximo_percentual?: number;
  must_change_password?: boolean;
};

export const canSell = (user: WebUser | null) => !!user && (
  ['admin', 'gestor', 'funcionario'].includes(user.role ?? '')
  || !!user.permissions?.includes('vendas.criar')
);

type AuthValue = {
  user: WebUser | null;
  loading: boolean;
  signIn: (email: string, password: string, remember: boolean) => Promise<void>;
  signOut: () => Promise<void>;
  updateUser: (user: Partial<WebUser>) => void;
  can: (permission: string) => boolean;
};

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<WebUser | null>(null);
  const [loading, setLoading] = useState(true);
  const router = useRouter();
  const pathname = usePathname();

  const loadUser = useCallback(async () => {
    try {
      const response = await apiFetch<unknown>('/me');
      setUser(unwrap<WebUser>(response as never));
    } catch {
      setUser(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { void loadUser(); }, [loadUser]);

  useEffect(() => {
    const forceLogout = () => {
      setUser(null);
      if (!isPublicPath(window.location.pathname)) router.replace('/login');
    };
    window.addEventListener('gestorize:unauthorized', forceLogout);
    return () => window.removeEventListener('gestorize:unauthorized', forceLogout);
  }, [router]);

  useEffect(() => {
    if (loading) return;
    if (!user && !isPublicPath(pathname)) router.replace('/login');
    if (user?.must_change_password && pathname !== '/primeiro-acesso') router.replace('/primeiro-acesso');
    if (user && !user.must_change_password && (isPublicPath(pathname) || pathname === '/primeiro-acesso')) router.replace('/');
  }, [loading, pathname, router, user]);

  const signIn = async (email: string, password: string, remember: boolean) => {
    await apiFetch('/login', { method: 'POST', body: JSON.stringify({ email, password, remember }) });
    if (remember) window.localStorage.setItem('gestorize-last-login-email', email.trim());
    else window.localStorage.removeItem('gestorize-last-login-email');
    await loadUser();
    router.replace('/');
  };

  const signOut = async () => {
    try { await apiFetch('/logout', { method: 'POST', body: '{}' }); }
    finally {
      setUser(null);
      router.replace('/login');
    }
  };

  const updateUser = (updated: Partial<WebUser>) => setUser((current) => current ? { ...current, ...updated } : current);

  const value = useMemo<AuthValue>(() => ({
    user,
    loading,
    signIn,
    signOut,
    updateUser,
    can: (permission) => !!user && (user.role === 'admin' || !!user.permissions?.includes(permission)),
  }), [loading, user]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) throw new Error('useAuth deve ser usado dentro de AuthProvider.');
  return context;
}
