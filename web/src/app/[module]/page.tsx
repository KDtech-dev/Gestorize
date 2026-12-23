'use client';

import { useParams } from 'next/navigation';
import { AppShell } from '@/components/AppShell';
import { ClientsPage } from '@/components/ClientsPage';
import { ProductsPage } from '@/components/ProductsPage';
import { SuppliersPage } from '@/components/SuppliersPage';
import { QuotesPage } from '@/components/QuotesPage';
import { EmployeesPage } from '@/components/EmployeesPage';
import { SalesOverview } from '@/components/SalesOverview';
import { ReportsPage } from '@/components/ReportsPage';
import { useAuth } from '@/context/AuthContext';

const modulePermissions: Record<string, string> = {
  clientes: 'clientes.ver',
  produtos: 'produtos.ver',
  fornecedores: 'fornecedores.ver',
  orcamentos: 'orcamentos.ver',
  funcionarios: 'users.ver',
  vendas: 'vendas.ver',
  relatorios: 'relatorios.ver',
};

export default function ModulePage() {
  const params = useParams<{ module: string }>();
  const moduleName = params.module;
  const permission = modulePermissions[moduleName];
  const { can, loading, user } = useAuth();
  const isGlobalAdmin = user?.role === 'admin' && !user.organization_id;

  if (loading) return <div className="boot-screen"><span className="spinner" />Carregando…</div>;
  if (isGlobalAdmin || !permission || !can(permission)) return <AppShell><section className="empty-state"><span className="empty-icon">⌁</span><h1>Acesso indisponível</h1><p>Seu perfil não possui acesso a esta área.</p></section></AppShell>;
  if (moduleName === 'vendas') return <AppShell><SalesOverview /></AppShell>;
  if (moduleName === 'clientes') return <AppShell><ClientsPage /></AppShell>;
  if (moduleName === 'produtos') return <AppShell><ProductsPage /></AppShell>;
  if (moduleName === 'fornecedores') return <AppShell><SuppliersPage /></AppShell>;
  if (moduleName === 'orcamentos') return <AppShell><QuotesPage /></AppShell>;
  if (moduleName === 'funcionarios') return <AppShell><EmployeesPage /></AppShell>;
  return <AppShell><ReportsPage /></AppShell>;
}
