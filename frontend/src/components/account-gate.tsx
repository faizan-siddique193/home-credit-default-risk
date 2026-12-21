"use client";

import { useEffect, useState, type FormEvent, type ReactNode } from "react";
import { ApiError, apiRequest } from "@/lib/api-client";

type Session = { email: string; expires: number };

function SignIn() {
  const [visible, setVisible] = useState(false);
  const [register, setRegister] = useState(false);
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const fields = new FormData(form);
    setBusy(true);
    setError("");
    setNotice("");
    try {
      await apiRequest(register ? "/auth/register" : "/auth/login", {
        method: "POST",
        body: JSON.stringify(Object.fromEntries(fields)),
      });
      if (!register) {
        window.location.reload();
        return;
      }
      setVisible(false);
      setRegister(false);
      setNotice("Account created. Sign in with your new password.");
      const password = form.querySelector("input[name=password]") as HTMLInputElement;
      password.value = "";
      password.focus();
    } catch (err) {
      const status = err instanceof ApiError ? err.status : 0;
      setError(status === 409 ? "This email is registered. Sign in instead."
        : status === 401 ? "Your email or password is incorrect."
        : status === 422 ? "Check your email and use a password of 12 to 72 bytes."
        : "Account service unavailable. Please try again.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <main className="account-screen">
      <div className="access-layout">
      <section className="access-intro" aria-label="About CreditLens">
        <div className="account-brand"><span className="brand-mark">CL</span> CreditLens</div>
        <div>
          <p className="access-kicker">HOME CREDIT RESEARCH</p>
          <h2>What changes when a credit score is missing?</h2>
          <p>Try a fictional applicant, compare two models and explore what shaped each prediction.</p>
        </div>
        <figure>
          <figcaption>Sample default probabilities</figcaption>
          <div>Standard <strong>5.5%</strong></div>
          <meter min="0" max="10" value="5.5" aria-label="Standard example, 5.5 percent" />
          <div>Thin-file <strong>7.0%</strong></div>
          <meter min="0" max="10" value="7" aria-label="Thin-file example, 7 percent" />
          <small>0–10% scale · Synthetic example only</small>
        </figure>
      </section>
      <form className="account-card" onSubmit={submit}>
        <h1>{register ? "Create an account" : "Sign in to CreditLens"}</h1>
        <p>{register ? "Use a fictional email and a unique test password. Never enter real applicant data." : "Access your saved predictions or create a test account to explore the sample."}</p>
        <label>Email address<input required type="email" name="email" autoComplete="username" placeholder="analyst@example.test" /></label>
        <div className="password-control">
          <label htmlFor="login-password">Password</label>
          <button type="button" aria-controls="login-password" onClick={() => setVisible(!visible)}>
            {visible ? "Hide" : "Show"}
          </button>
          <input id="login-password" required type={visible ? "text" : "password"} name="password" minLength={12} maxLength={72}
          autoComplete={register ? "new-password" : "current-password"} />
        </div>
        {register && <p>Use at least 12 characters and no more than 72 bytes.</p>}
        {notice && <p role="status">{notice}</p>}
        {error && <p role="alert">{error}</p>}
        <button className="button button-primary" disabled={busy} type="submit">
          {busy ? "Please waitâ€¦" : register ? "Register" : "Sign in"}
        </button>
        <button type="button" className="button button-secondary" disabled={busy}
          onClick={() => { setVisible(false); setRegister(!register); setError(""); setNotice(""); }}>
          {register ? "Back to sign in" : "Create account"}
        </button>
      </form>
      </div>
    </main>
  );
}

export function AccountGate({ children }: { children: ReactNode }) {
  const [session, setSession] = useState<Session | null>();
  const [offline, setOffline] = useState(false);

  useEffect(() => {
    let active = true;
    let timer: ReturnType<typeof setTimeout>;
    const expire = () => setSession(null);
    const refresh = async () => {
      try {
        const current = await apiRequest<Session>("/auth/session");
        if (!active) return;
        setOffline(false);
        setSession(current);
        clearTimeout(timer);
        timer = setTimeout(expire, Math.max(0, current.expires * 1000 - Date.now()));
      } catch (error) {
        if (!active) return;
        setOffline(!(error instanceof ApiError && error.status === 401));
        setSession(null);
      }
    };
    void refresh();
    window.addEventListener("creditlens-expired", expire);
    window.addEventListener("focus", refresh);
    return () => {
      active = false;
      clearTimeout(timer);
      window.removeEventListener("creditlens-expired", expire);
      window.removeEventListener("focus", refresh);
    };
  }, []);

  if (offline) return <main className="account-screen"><button className="button button-secondary" onClick={() => location.reload()}>Connection lost. Retry</button></main>;
  if (session === undefined) return <main className="account-screen" role="status">Checking your sessionâ€¦</main>;
  if (!session) return <SignIn />;
  return <div key={session.email}>{children}</div>;
}

export function SignOut() {
  const [failed, setFailed] = useState(false);
  async function logout() {
    try {
      await apiRequest("/auth/logout", { method: "POST", body: "{}" });
      window.location.reload();
    } catch {
      setFailed(true);
    }
  }
  return <button type="button" className="button button-secondary" onClick={logout}>
    {failed ? "Retry sign out" : "Sign out"}
  </button>;
}
