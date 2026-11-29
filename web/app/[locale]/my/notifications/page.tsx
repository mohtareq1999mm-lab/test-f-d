'use client';

import { useCallback, useEffect, useState } from 'react';
import { apiFetch, apiJson } from '@/lib/auth';
import { formatDateTime } from '@/lib/format';
import { dictionary, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { Notification, Paginated } from '@/lib/types';
import { Button, Card, EmptyState, SectionTitle, Spinner } from '@/components/ui';

export default function NotificationsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const { ready } = useSession();
  const [items, setItems] = useState<Notification[] | null>(null);
  const [unread, setUnread] = useState(0);

  const load = useCallback(async () => {
    const response = await apiFetch('/notifications');

    if (!response.ok) {
      setItems([]);

      return;
    }

    const body = (await response.json()) as Paginated<Notification>;
    setItems(body.data);
    setUnread(body.meta.unread_count ?? 0);
  }, []);

  useEffect(() => {
    if (ready) {
      void load();
    }
  }, [ready, load]);

  const markRead = async (id: string) => {
    await apiJson(`/notifications/${id}/read`, { method: 'POST' });
    await load();
    window.dispatchEvent(new Event('notifications:changed'));
  };

  const markAll = async () => {
    await apiJson('/notifications/read-all', { method: 'POST' });
    await load();
    window.dispatchEvent(new Event('notifications:changed'));
  };

  if (items === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle
        action={
          unread > 0 ? (
            <Button tone="secondary" onClick={() => void markAll()}>
              {t.markAllRead}
            </Button>
          ) : null
        }
      >
        {t.notifications}
      </SectionTitle>

      {items.length === 0 ? (
        <EmptyState>{t.noNotifications}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-2">
          {items.map((item) => (
            <li key={item.id}>
              <Card className={`flex flex-col gap-1 ${item.read_at === null ? 'border-accent/40' : ''}`}>
                <div className="flex items-center justify-between gap-2">
                  <p className="font-semibold text-ink">
                    {typeof item.data.title === 'string' ? item.data.title : typeof item.data.message === 'string' ? item.data.message : item.type ?? ''}
                  </p>
                  <span className="text-xs text-muted">{formatDateTime(item.created_at, locale)}</span>
                </div>
                {typeof item.data.body === 'string' ? <p className="text-sm text-body">{item.data.body}</p> : null}
                {item.read_at === null ? (
                  <button type="button" onClick={() => void markRead(item.id)} className="self-start text-xs text-accent-strong">
                    {t.markRead}
                  </button>
                ) : null}
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
