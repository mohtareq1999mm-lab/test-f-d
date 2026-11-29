import { afterEach, describe, expect, it, vi } from 'vitest';
import { apiFetch, getAccessToken, setAccessToken } from '@/lib/auth';

describe('auth token store', () => {
  afterEach(() => {
    setAccessToken(null);
    vi.restoreAllMocks();
  });

  it('keeps the access token in memory only', () => {
    setAccessToken('token-1');

    expect(getAccessToken()).toBe('token-1');
  });

  it('sends the bearer token and retries once after a 401', async () => {
    setAccessToken('expired');

    const calls: Array<string | undefined> = [];
    const fetchMock = vi.fn(async (url: string, init: RequestInit) => {
      calls.push((init.headers as Record<string, string>).Authorization);

      if (url.endsWith('/auth/refresh')) {
        return new Response(JSON.stringify({ data: { token: 'fresh', user: { id: 1, name: 'A', locale: 'ar' } } }), {
          status: 200,
        });
      }

      return new Response(JSON.stringify({ data: [] }), {
        status: calls.length === 1 ? 401 : 200,
      });
    });

    vi.stubGlobal('fetch', fetchMock);

    const response = await apiFetch('/notifications');

    expect(response.status).toBe(200);
    expect(calls).toEqual(['Bearer expired', undefined, 'Bearer fresh']);
    expect(getAccessToken()).toBe('fresh');
  });
});
