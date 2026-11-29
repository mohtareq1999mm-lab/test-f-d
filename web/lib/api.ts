import { type Locale } from './i18n';

export function apiBase(): string {
  return process.env.NEXT_PUBLIC_API_BASE_URL ?? process.env.API_BASE_URL ?? 'http://localhost:8000/api/v1';
}

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly errors: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

/** Server-side reads: never cached, always the locale the page is in. */
export async function getJson<T>(path: string, locale: Locale): Promise<T> {
  const response = await fetch(`${apiBase()}${path}`, {
    headers: { Accept: 'application/json', 'Accept-Language': locale },
    cache: 'no-store',
  });

  if (!response.ok) {
    throw new ApiError(response.status, `GET ${path} failed with ${response.status}`);
  }

  return (await response.json()) as T;
}

/** Server-side reads that may legitimately be missing (404 means not found). */
export async function getJsonOrNull<T>(path: string, locale: Locale): Promise<T | null> {
  try {
    return await getJson<T>(path, locale);
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      return null;
    }

    throw error;
  }
}

/** Turns a failed response into an ApiError with the API's field messages. */
export async function toApiError(response: Response): Promise<ApiError> {
  let message = `HTTP ${response.status}`;
  let errors: Record<string, string[]> = {};

  try {
    const body = (await response.json()) as { message?: string; errors?: Record<string, string[]> };
    message = body.message ?? message;
    errors = body.errors ?? {};
  } catch {
    // A non-JSON failure keeps the status line as its message.
  }

  return new ApiError(response.status, message, errors);
}
