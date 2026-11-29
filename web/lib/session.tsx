'use client';

import { useRouter } from 'next/navigation';
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { onSessionChange, refreshSession, signOut } from './auth';
import type { Locale } from './i18n';
import type { User } from './types';

type SessionState = {
  user: User | null;
  ready: boolean;
  can: (permission: string) => boolean;
  signOut: () => Promise<void>;
  reload: () => Promise<void>;
};

const SessionContext = createContext<SessionState>({
  user: null,
  ready: false,
  can: () => false,
  signOut: async () => {},
  reload: async () => {},
});

/**
 * The signed-in user, asked for once per page load. The access token is in
 * memory, so a reload starts from the refresh cookie; until that answers the
 * screen shows a loading state instead of a signed-out flash.
 */
export function SessionProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [ready, setReady] = useState(false);

  const reload = useCallback(async () => {
    const session = await refreshSession();
    setUser(session?.data ?? null);
    setReady(true);
  }, []);

  useEffect(() => {
    void reload();

    return onSessionChange((next) => {
      setUser(next);
      setReady(true);
    });
  }, [reload]);

  const value = useMemo<SessionState>(
    () => ({
      user,
      ready,
      can: (permission: string) => user?.permissions?.includes(permission) ?? false,
      signOut,
      reload,
    }),
    [user, ready, reload],
  );

  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>;
}

export function useSession(): SessionState {
  return useContext(SessionContext);
}

/**
 * Client-side guard for the account and admin areas. The API still checks every
 * call; this only keeps a screen the user cannot use out of his way.
 */
export function useRequireUser(locale: Locale, permission?: string): SessionState & { blocked: boolean } {
  const session = useSession();
  const router = useRouter();

  useEffect(() => {
    if (!session.ready) {
      return;
    }

    if (session.user === null) {
      router.replace(`/${locale}/login?next=${encodeURIComponent(window.location.pathname)}`);

      return;
    }

    if (permission !== undefined && !session.can(permission)) {
      router.replace(`/${locale}/my`);
    }
  }, [session, router, locale, permission]);

  return { ...session, blocked: session.user === null };
}
