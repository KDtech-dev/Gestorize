'use client';

import Image from 'next/image';
import Link from 'next/link';
import { useTheme } from '@/context/ThemeContext';

export default function RecuperarSenhaPage() {
  const { mode, toggle } = useTheme();

  return <main className="login-page">
    <button type="button" className="login-mobile-theme" onClick={toggle} aria-label={mode === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro'}>
      <span aria-hidden>{mode === 'dark' ? '☀' : '☾'}</span>{mode === 'dark' ? 'Claro' : 'Escuro'}
    </button>
    <header className="login-mobile-header">
      <Image src={mode === 'dark' ? '/images/Logo.png' : '/images/LogoLight.png'} alt="Gestorize" width={170} height={145} priority />
      <h1>Gestorize</h1>
      <p>O seu sistema de gestão empresarial</p>
    </header>
    <section className="login-aside">
      <div className="brand brand-light"><Image src="/images/LogoLight.png" alt="Gestorize" width={64} height={56} priority /><span>Gestorize</span></div>
      <div className="login-pitch"><span className="eyebrow">GESTÃO DO SEU NEGÓCIO</span><h1>Mais clareza para cuidar de cada parte da sua operação.</h1><p>Clientes, produtos, orçamentos e vendas em um só lugar.</p></div>
      <div className="aside-bottom">Uma experiência integrada ao aplicativo Gestorize.</div>
    </section>
    <section className="login-form-wrap"><div className="login-card">
      <div className="mobile-brand brand"><Image src={mode === 'dark' ? '/images/LogoLight.png' : '/images/Logo.png'} alt="Gestorize" width={58} height={50} /><span>Gestorize</span></div>
      <span className="eyebrow">RECUPERAR ACESSO</span><h2>Esqueceu a senha?</h2>
      <p className="muted">Quem redefine a sua senha é o gestor da sua empresa. Para voltar a entrar:</p>
      <ol className="muted" style={{ paddingLeft: 20, lineHeight: 1.7 }}>
        <li>Peça ao gestor para abrir Funcionários, editar o seu cadastro e definir uma nova senha.</li>
        <li>Entre com o seu e-mail e a senha que ele definir.</li>
        <li>Em seguida, o Gestorize vai pedir que você crie uma senha só sua.</li>
      </ol>
      <p className="muted">Se você é o gestor, peça a outro gestor ou ao administrador da sua empresa.</p>
      <Link href="/login" className="primary-button login-submit" style={{ textDecoration: 'none' }}>Voltar para o login<span aria-hidden>→</span></Link>
    </div></section>
  </main>;
}
