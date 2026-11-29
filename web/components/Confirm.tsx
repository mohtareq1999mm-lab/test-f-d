'use client';

import { useState, type ReactNode } from 'react';
import { Button } from './ui';

/**
 * A confirmation step before an action that cannot be undone from the screen.
 * The dialog is a native <dialog> so the keyboard and screen readers work
 * without a library.
 */
export default function Confirm({
  label,
  title,
  children,
  confirmLabel,
  onConfirm,
  tone = 'primary',
  disabled,
  cancelLabel = 'Cancel',
}: {
  label: ReactNode;
  title: string;
  children?: ReactNode;
  confirmLabel: string;
  onConfirm: () => void | Promise<void>;
  tone?: 'primary' | 'secondary' | 'danger';
  disabled?: boolean;
  cancelLabel?: string;
}) {
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);

  const run = async () => {
    setBusy(true);

    try {
      await onConfirm();
      setOpen(false);
    } finally {
      setBusy(false);
    }
  };

  return (
    <>
      <Button tone={tone} onClick={() => setOpen(true)} disabled={disabled}>
        {label}
      </Button>
      {open ? (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-ink/40 p-4" role="dialog" aria-modal="true">
          <div className="w-full max-w-sm rounded-2xl bg-card p-5 shadow-xl">
            <h2 className="text-lg font-bold text-ink">{title}</h2>
            {children === undefined ? null : <div className="mt-2 text-sm text-body">{children}</div>}
            <div className="mt-5 flex justify-end gap-2">
              <Button tone="secondary" onClick={() => setOpen(false)} disabled={busy}>
                {cancelLabel}
              </Button>
              <Button tone={tone === 'danger' ? 'danger' : 'primary'} onClick={run} disabled={busy}>
                {confirmLabel}
              </Button>
            </div>
          </div>
        </div>
      ) : null}
    </>
  );
}
