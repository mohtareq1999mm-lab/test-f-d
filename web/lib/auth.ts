import { apiBase, toApiError } from './api';
import type { Session, User } from './types';

/**
 * The access token lives in memory only, never in localStorage: a script that
 * runs on the page cannot read it back after a reload, and a reload asks the
 * HttpOnly refresh cookie for a new one.
 */
/** The page language, so API messages come back in the language the visitor reads. */
function pageLocale(): string {
  if (typeof window === 'undefined') {
    return 'ar';
  }

  return window.location.pathname.split('/')[1] === 'en' ? 'en' : 'ar';
}

let accessToken: string | null = null;
let currentUser: User | null = null;
let refreshInFlight: Promise<Session | null> | null = null;

type Listener = (user: User | null) => void;
const listeners = new Set<Listener>();

export function setAccessToken(token: string | null): void {
  accessToken = token;
}

export function getAccessToken(): string | null {
  return accessToken;
}

export function currentSessionUser(): User | null {
  return currentUser;
}

function announce(user: User | null): void {
  currentUser = user;
  listeners.forEach((listener) => listener(user));
}

export function onSessionChange(listener: Listener): () => void {
  listeners.add(listener);

  return () => listeners.delete(listener);
}

function store(session: Session): Session {
  setAccessToken(session.access_token);
  announce(session.data);

  return session;
}

/** Exchanges the HttpOnly refresh cookie for a new access token. */
export async function refreshSession(): Promise<Session | null> {
  if (refreshInFlight !== null) {
    return refreshInFlight;
  }

  refreshInFlight = (async () => {
    try {
      const response = await fetch(`${apiBase()}/auth/refresh`, {
        method: 'POST',
        credentials: 'include',
        headers: { Accept: 'application/json', 'Accept-Language': pageLocale() },
      });

      if (!response.ok) {
        setAccessToken(null);
        announce(null);

        return null;
      }

      return store((await response.json()) as Session);
    } finally {
      refreshInFlight = null;
    }
  })();

  return refreshInFlight;
}

export async function signIn(identifier: string, password: string): Promise<Session> {
  const response = await fetch(`${apiBase()}/auth/login`, {
    method: 'POST',
    credentials: 'include',
    headers: { Accept: 'application/json', 'Accept-Language': pageLocale(), 'Content-Type': 'application/json' },
    body: JSON.stringify({ identifier, password }),
  });

  if (!response.ok) {
    throw await toApiError(response);
  }

  return store((await response.json()) as Session);
}

/** Exchanges the Google ID token for a session; the API creates the account the first time. */
export async function signInWithGoogle(idToken: string): Promise<Session> {
  const response = await fetch(`${apiBase()}/auth/google`, {
    method: 'POST',
    credentials: 'include',
    headers: { Accept: 'application/json', 'Accept-Language': pageLocale(), 'Content-Type': 'application/json' },
    body: JSON.stringify({ id_token: idToken }),
  });

  if (!response.ok) {
    throw await toApiError(response);
  }

  return store((await response.json()) as Session);
}

export async function signOut(): Promise<void> {
  await apiFetch('/auth/logout', { method: 'POST' });
  setAccessToken(null);
  announce(null);
}

/**
 * A call that carries the access token, and tries the refresh cookie once when
 * the token has expired before it gives up.
 */
export async function apiFetch(path: string, init: RequestInit = {}): Promise<Response> {
  const send = (token: string | null) =>
    fetch(`${apiBase()}${path}`, {
      ...init,
      credentials: 'include',
      headers: {
        Accept: 'application/json',
        'Accept-Language': pageLocale(),
        ...(token === null ? {} : { Authorization: `Bearer ${token}` }),
        ...(init.headers ?? {}),
      },
    });

  let response = await send(accessToken);

  if (response.status === 401) {
    const session = await refreshSession();
    response = await send(session?.access_token ?? null);
  }

  return response;
}

/** A JSON call that throws an ApiError with the API's messages. */
export async function apiJson<T>(path: string, init: RequestInit = {}): Promise<T> {
  const isForm = init.body instanceof FormData;

  const response = await apiFetch(path, {
    ...init,
    headers: {
      ...(isForm ? {} : { 'Content-Type': 'application/json' }),
      ...(init.headers ?? {}),
    },
  });

  if (!response.ok) {
    throw await toApiError(response);
  }

  if (response.status === 204) {
    return undefined as T;
  }

  return (await response.json()) as T;
}

/**
 * Downloads a file the API keeps behind the session (an invoice PDF, a payment
 * proof) and hands it to the browser, so the token never goes into a URL.
 */
export class DownloadError extends Error {
  constructor(public readonly status: number) {
    super(`download failed: ${status}`);
  }
}

export async function downloadWithAuth(path: string, fallbackName: string): Promise<void> {
  const response = await apiFetch(path);

  if (!response.ok) {
    throw new DownloadError(response.status);
  }

  const blob = await response.blob();
  const disposition = response.headers.get('content-disposition') ?? '';
  const match = /filename="?([^";]+)"?/.exec(disposition);
  const name = match?.[1] ?? fallbackName;
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = name;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}

export function jsonBody(data: unknown): RequestInit {
  return { body: JSON.stringify(data) };
}
