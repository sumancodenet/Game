import React, { createContext, useCallback, useContext, useMemo, useRef, useState } from 'react';
import { CheckCircle2, Info, X, XCircle } from 'lucide-react';

var ToastContext = createContext(null);

var TYPES = {
  success: { icon: CheckCircle2, iconClass: 'text-emerald-500' },
  error: { icon: XCircle, iconClass: 'text-red-500' },
  info: { icon: Info, iconClass: 'text-sky-500' }
};

export function ToastProvider({ children }) {
  var [toasts, setToasts] = useState([]);
  var counter = useRef(0);

  var remove = useCallback(function (id) {
    setToasts(function (list) {
      return list.filter(function (toast) {
        return toast.id !== id;
      });
    });
  }, []);

  var push = useCallback(
    function (message, type) {
      var id = ++counter.current;
      setToasts(function (list) {
        return list.concat([{ id: id, message: message, type: type }]);
      });
      window.setTimeout(function () {
        remove(id);
      }, 4200);
    },
    [remove]
  );

  var api = useMemo(
    function () {
      return {
        success: function (message) {
          push(message, 'success');
        },
        error: function (message) {
          push(message, 'error');
        },
        info: function (message) {
          push(message, 'info');
        }
      };
    },
    [push]
  );

  return (
    <ToastContext.Provider value={api}>
      {children}
      <div className="pointer-events-none fixed inset-x-4 bottom-4 z-[100] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-5">
        {toasts.map(function (toast) {
          var type = TYPES[toast.type] || TYPES.info;
          var Icon = type.icon;
          return (
            <div
              key={toast.id}
              className="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-line bg-white p-3 shadow-lg animate-slide-up"
            >
              <Icon className={['mt-0.5 h-5 w-5 shrink-0', type.iconClass].join(' ')} />
              <p className="flex-1 text-sm leading-snug text-slate-700">{toast.message}</p>
              <button
                type="button"
                onClick={function () {
                  remove(toast.id);
                }}
                className="rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                aria-label="Dismiss notification"
              >
                <X className="h-3.5 w-3.5" />
              </button>
            </div>
          );
        })}
      </div>
    </ToastContext.Provider>
  );
}

var FALLBACK = {
  success: function () {},
  error: function () {},
  info: function () {}
};

export function useToast() {
  return useContext(ToastContext) || FALLBACK;
}
