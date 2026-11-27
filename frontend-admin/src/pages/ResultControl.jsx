import React, { useState } from 'react';
import { CheckCircle2, Info, Trash2, Zap } from 'lucide-react';
import { request } from '../api.js';
import {
  Badge,
  Button,
  Card,
  CardHeader,
  ConfirmDialog,
  PageHeader,
  useToast
} from '../components/ui/index.js';
import { titleCase } from '../lib/status.js';

var NUMBERS = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9];

export default function ResultControl() {
  var toast = useToast();
  var [num, setNum] = useState(5);
  var [confirm, setConfirm] = useState(null);
  var [busy, setBusy] = useState(false);
  var [message, setMessage] = useState('');

  var color = num === 0 || num === 5 ? 'violet' : num % 2 === 0 ? 'red' : 'green';
  var size = num >= 5 ? 'big' : 'small';
  var colorBg = { violet: 'bg-violet-500', red: 'bg-red-500', green: 'bg-emerald-500' }[color];
  var colorTone = { violet: 'brand', red: 'danger', green: 'success' }[color];

  function forceResult() {
    setBusy(true);
    request('/api/admin/result-control', {
      method: 'POST',
      body: {
        gameType: 'color_prediction',
        result: { number: num, color: color, size: size }
      }
    })
      .then(function (data) {
        if (data.success) {
          toast.success(data.message || 'Result override saved for the next round.');
          setMessage(
            'Forced result: ' +
              num +
              ' (' +
              titleCase(color) +
              ', ' +
              titleCase(size) +
              ') for the next round.'
          );
        } else {
          toast.error(data.message || 'Could not force the result.');
        }
      })
      .catch(function () {
        toast.error('Could not reach the server.');
      })
      .finally(function () {
        setBusy(false);
        setConfirm(null);
      });
  }

  function clearResult() {
    setBusy(true);
    request('/api/admin/result-control', {
      method: 'DELETE',
      body: { gameType: 'color_prediction' }
    })
      .then(function (data) {
        if (data.success) {
          toast.success('Forced result cleared.');
          setMessage('No forced result is active. The next round will use the normal round engine.');
        } else {
          toast.error(data.message || 'Could not clear the forced result.');
        }
      })
      .catch(function () {
        toast.error('Could not reach the server.');
      })
      .finally(function () {
        setBusy(false);
        setConfirm(null);
      });
  }

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Game control"
        title="Result Control"
        description="Force the outcome of the next color prediction round."
      />

      <div className="grid gap-4 lg:grid-cols-[1.2fr_0.8fr]">
        <Card>
          <CardHeader
            title="Pick a number"
            description="The selected number determines the color and size."
          />
          <div className="p-5">
            <div className="grid grid-cols-5 gap-2">
              {NUMBERS.map(function (number) {
                var selected = num === number;
                return (
                  <button
                    key={number}
                    type="button"
                    onClick={function () {
                      setNum(number);
                    }}
                    className={[
                      'flex h-14 items-center justify-center rounded-xl border text-lg font-bold transition',
                      selected
                        ? 'border-brand-500 bg-brand-50 text-brand-700 ring-4 ring-brand-100'
                        : 'border-line bg-white text-slate-600 hover:border-brand-200 hover:bg-brand-50/50'
                    ].join(' ')}
                  >
                    {number}
                  </button>
                );
              })}
            </div>

            <div className="mt-5 flex items-start gap-2 rounded-xl border border-amber-100 bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-700">
              <Info className="mt-0.5 h-4 w-4 shrink-0" />
              <p>
                The override applies to the next round only. It is cleared automatically after the
                result is declared.
              </p>
            </div>
          </div>
        </Card>

        <Card className="flex flex-col">
          <CardHeader title="Preview & apply" description="Confirm the forced outcome." />
          <div className="flex flex-1 flex-col gap-4 p-5">
            <div className="rounded-2xl border border-line bg-slate-50 p-5 text-center">
              <div
                className={[
                  'mx-auto flex h-20 w-20 items-center justify-center rounded-2xl text-3xl font-extrabold text-white shadow-lg',
                  colorBg
                ].join(' ')}
              >
                {num}
              </div>
              <div className="mt-4 flex items-center justify-center gap-2">
                <Badge tone={colorTone}>{titleCase(color)}</Badge>
                <Badge tone="neutral">{titleCase(size)}</Badge>
              </div>
              <p className="mt-2 text-[11px] text-slate-400">
                Number {num} · {titleCase(color)} · {titleCase(size)}
              </p>
            </div>

            <div className="flex gap-2">
              <Button
                variant="secondary"
                size="md"
                className="flex-1"
                icon={Trash2}
                onClick={function () {
                  setConfirm('clear');
                }}
              >
                Clear
              </Button>
              <Button
                size="md"
                className="flex-1"
                icon={Zap}
                onClick={function () {
                  setConfirm('force');
                }}
              >
                Force result
              </Button>
            </div>

            {message ? (
              <div className="flex items-start gap-2 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2.5 text-xs leading-relaxed text-emerald-700">
                <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" />
                <p>{message}</p>
              </div>
            ) : null}
          </div>
        </Card>
      </div>

      <ConfirmDialog
        open={confirm === 'force'}
        onClose={function () {
          if (!busy) setConfirm(null);
        }}
        onConfirm={forceResult}
        title={'Force result ' + num + '?'}
        message={
          'The next color prediction round will end with number ' +
          num +
          ' (' +
          titleCase(color) +
          ', ' +
          titleCase(size) +
          '). This override applies once and clears after the round.'
        }
        confirmLabel="Force result"
        loading={busy}
      />

      <ConfirmDialog
        open={confirm === 'clear'}
        onClose={function () {
          if (!busy) setConfirm(null);
        }}
        onConfirm={clearResult}
        title="Clear forced result?"
        message="Any active override will be removed. The next round will be decided by the normal round engine."
        confirmLabel="Clear override"
        tone="danger"
        loading={busy}
      />
    </div>
  );
}
