import React, { useEffect, useState } from 'react';
import { RotateCcw, Save, SlidersHorizontal } from 'lucide-react';
import { request } from '../api.js';
import {
  Button,
  Card,
  CardBody,
  CardHeader,
  EmptyState,
  Field,
  Input,
  PageHeader,
  Skeleton,
  Toggle,
  useToast
} from '../components/ui/index.js';
import { titleCase } from '../lib/status.js';

var GROUPS = [
  {
    id: 'limits',
    title: 'Game limits',
    description: 'Betting boundaries applied to every round.',
    fields: [
      {
        key: 'min_bet',
        label: 'Minimum bet',
        type: 'number',
        prefix: '₹',
        step: '1',
        hint: 'Smallest allowed bet amount.'
      },
      {
        key: 'max_bet',
        label: 'Maximum bet',
        type: 'number',
        prefix: '₹',
        step: '1',
        hint: 'Largest allowed bet amount.'
      }
    ]
  },
  {
    id: 'round',
    title: 'Round configuration',
    description: 'Timing for the color prediction round loop.',
    fields: [
      {
        key: 'round_duration',
        label: 'Round duration',
        type: 'number',
        suffix: 'sec',
        step: '1',
        hint: 'Length of one betting round in seconds.'
      }
    ]
  },
  {
    id: 'profit',
    title: 'Profit control',
    description: 'House-edge behaviour when selecting round outcomes.',
    fields: [
      {
        key: 'profit_mode',
        label: 'Profit mode',
        type: 'toggle',
        description: 'Choose outcomes that guarantee a minimum admin profit each round.'
      },
      {
        key: 'min_profit',
        label: 'Minimum profit',
        type: 'number',
        prefix: '₹',
        step: '1',
        hint: 'Minimum profit target per round when profit mode is on.'
      },
      {
        key: 'profit_top_probability',
        label: 'Top profit probability',
        type: 'number',
        step: '0.05',
        hint: 'Between 0 and 1. Higher values pick the most profitable outcome more often.'
      }
    ]
  }
];

var ALL_FIELDS = GROUPS.reduce(function (fields, group) {
  return fields.concat(group.fields);
}, []);

function isEnabled(value) {
  return value === 'on' || value === 'true' || value === '1' || value === true;
}

function SettingsSkeleton() {
  return (
    <div className="space-y-6">
      {[0, 1, 2].map(function (index) {
        return (
          <Card key={index}>
            <div className="border-b border-line px-5 py-4">
              <Skeleton className="h-4 w-32" />
              <Skeleton className="mt-2 h-3 w-56" />
            </div>
            <div className="grid gap-4 p-5 sm:grid-cols-2">
              <div>
                <Skeleton className="h-3 w-24" />
                <Skeleton className="mt-2 h-10 w-full" />
              </div>
              <div>
                <Skeleton className="h-3 w-24" />
                <Skeleton className="mt-2 h-10 w-full" />
              </div>
            </div>
          </Card>
        );
      })}
    </div>
  );
}

export default function Settings() {
  var toast = useToast();
  var [settings, setSettings] = useState({});
  var [initial, setInitial] = useState({});
  var [loading, setLoading] = useState(true);
  var [saving, setSaving] = useState(false);

  useEffect(function () {
    request('/api/admin/settings')
      .then(function (data) {
        if (data.success) {
          setSettings(data.settings || {});
          setInitial(data.settings || {});
        } else {
          toast.error(data.message || 'Failed to load settings.');
        }
      })
      .catch(function () {
        toast.error('Could not load settings.');
      })
      .finally(function () {
        setLoading(false);
      });
  }, []);

  var dirty = JSON.stringify(settings) !== JSON.stringify(initial);

  function update(key, value) {
    setSettings(function (previous) {
      var next = Object.assign({}, previous);
      next[key] = value;
      return next;
    });
  }

  function reset() {
    setSettings(Object.assign({}, initial));
  }

  function validate() {
    for (var i = 0; i < ALL_FIELDS.length; i++) {
      var field = ALL_FIELDS[i];
      if (field.type !== 'number') continue;
      if (!Object.prototype.hasOwnProperty.call(settings, field.key)) continue;
      var raw = settings[field.key];
      if (raw === '' || raw === null || raw === undefined || Number.isNaN(Number(raw))) {
        return field.label + ' must be a valid number.';
      }
    }

    if (
      settings.min_bet !== undefined &&
      settings.max_bet !== undefined &&
      Number(settings.min_bet) > Number(settings.max_bet)
    ) {
      return 'Minimum bet cannot be greater than maximum bet.';
    }

    if (settings.min_profit !== undefined && Number(settings.min_profit) < 0) {
      return 'Minimum profit cannot be negative.';
    }

    if (settings.round_duration !== undefined && Number(settings.round_duration) <= 0) {
      return 'Round duration must be greater than 0.';
    }

    if (settings.profit_top_probability !== undefined) {
      var probability = Number(settings.profit_top_probability);
      if (probability < 0 || probability > 1) {
        return 'Top profit probability must be between 0 and 1.';
      }
    }

    return null;
  }

  function save() {
    var error = validate();
    if (error) {
      toast.error(error);
      return;
    }

    setSaving(true);
    request('/api/admin/settings', { method: 'PUT', body: { settings: settings } })
      .then(function (data) {
        if (data.success) {
          toast.success('Settings saved.');
          setInitial(Object.assign({}, settings));
        } else {
          toast.error(data.message || 'Could not save settings.');
        }
      })
      .catch(function () {
        toast.error('Could not reach the server.');
      })
      .finally(function () {
        setSaving(false);
      });
  }

  var otherKeys = Object.keys(settings).filter(function (key) {
    return (
      !ALL_FIELDS.some(function (field) {
        return field.key === key;
      })
    );
  });

  function renderField(field) {
    if (field.type === 'toggle') {
      return (
        <div key={field.key} className="rounded-xl border border-line p-4 sm:col-span-2">
          <Toggle
            checked={isEnabled(settings[field.key])}
            onChange={function (checked) {
              update(field.key, checked ? 'on' : 'off');
            }}
            label={field.label}
            description={field.description}
          />
        </div>
      );
    }

    return (
      <Field key={field.key} label={field.label} hint={field.hint}>
        <div className="relative">
          {field.prefix ? (
            <span className="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">
              {field.prefix}
            </span>
          ) : null}
          <Input
            className={[field.prefix ? 'pl-7' : '', field.suffix ? 'pr-12' : ''].join(' ')}
            type={field.type === 'number' ? 'number' : 'text'}
            step={field.step}
            value={settings[field.key] === undefined ? '' : settings[field.key]}
            onChange={function (event) {
              update(field.key, event.target.value);
            }}
          />
          {field.suffix ? (
            <span className="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">
              {field.suffix}
            </span>
          ) : null}
        </div>
      </Field>
    );
  }

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Control"
        title="Settings"
        description="Configure betting limits, round timing and profit controls."
      />

      {loading ? (
        <SettingsSkeleton />
      ) : Object.keys(settings).length === 0 ? (
        <Card>
          <EmptyState
            icon={SlidersHorizontal}
            title="No settings found"
            description="Configuration values will appear here once they are added to the database."
          />
        </Card>
      ) : (
        <>
          {GROUPS.map(function (group) {
            var present = group.fields.filter(function (field) {
              return Object.prototype.hasOwnProperty.call(settings, field.key);
            });
            if (present.length === 0) return null;

            return (
              <Card key={group.id}>
                <CardHeader title={group.title} description={group.description} />
                <CardBody className="grid gap-4 sm:grid-cols-2">
                  {present.map(renderField)}
                </CardBody>
              </Card>
            );
          })}

          {otherKeys.length > 0 ? (
            <Card>
              <CardHeader
                title="Other settings"
                description="Additional configuration values stored in the database."
              />
              <CardBody className="grid gap-4 sm:grid-cols-2">
                {otherKeys.map(function (key) {
                  return (
                    <Field key={key} label={titleCase(key)}>
                      <Input
                        value={settings[key] === undefined ? '' : settings[key]}
                        onChange={function (event) {
                          update(key, event.target.value);
                        }}
                      />
                    </Field>
                  );
                })}
              </CardBody>
            </Card>
          ) : null}

          <div className="sticky bottom-4 z-10">
            <div className="flex flex-col gap-3 rounded-2xl border border-line bg-white/95 px-4 py-3 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
              <p
                className={[
                  'flex items-center gap-2 text-xs font-medium',
                  dirty ? 'text-amber-600' : 'text-slate-400'
                ].join(' ')}
              >
                <span
                  className={['h-2 w-2 rounded-full', dirty ? 'bg-amber-500' : 'bg-emerald-500'].join(' ')}
                />
                {dirty ? 'You have unsaved changes' : 'All changes saved'}
              </p>
              <div className="flex gap-2">
                <Button
                  variant="secondary"
                  size="sm"
                  icon={RotateCcw}
                  onClick={reset}
                  disabled={!dirty || saving}
                >
                  Reset
                </Button>
                <Button size="sm" icon={Save} onClick={save} loading={saving} disabled={!dirty}>
                  Save changes
                </Button>
              </div>
            </div>
          </div>
        </>
      )}
    </div>
  );
}
