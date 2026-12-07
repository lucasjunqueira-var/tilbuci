/*
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
(function () {
  'use strict';

  var api = null;
  var accumulated = 0;
  var runningSince = null;
  var sent = false;
  var state = 'starting';
  var initError = null;
  var initialization = null;
  var learner = { name: '', id: '' };

  /* ------------------------------------------------------------------ */
  /* internal helpers                                                    */
  /* ------------------------------------------------------------------ */

  function tbel_findApi(target) {
    var hops = 0;

    while (target && hops < 10) {
      try {
        if (target.API && typeof target.API.LMSInitialize === 'function') {
          return target.API;
        }
      } catch (e) {
        /* inaccessible window: keep walking up */
      }

      if (target.parent && target.parent !== target) {
        target = target.parent;
      } else if (target.opener) {
        target = target.opener;
      } else {
        break;
      }

      hops += 1;
    }

    return null;
  }

  function tbel_pad(number) {
    return (number < 10 ? '0' : '') + number;
  }

  /* SCORM 1.2 CMITimespan: HHHH:MM:SS.SS */
  function tbel_time(milliseconds) {
    var total = Math.max(0, Math.floor(milliseconds / 1000));
    var hours = Math.floor(total / 3600);
    var rest = total - hours * 3600;
    var minutes = Math.floor(rest / 60);
    var seconds = rest - minutes * 60;

    return tbel_pad(hours) + ':' + tbel_pad(minutes) + ':' + tbel_pad(seconds) + '.00';
  }

  function tbel_lastError() {
    var code = api.LMSGetLastError();
    return code + ' — ' + api.LMSGetErrorString(code);
  }

  function tbel_setValue(element, value) {
    return api.LMSSetValue(element, String(value)) === 'true';
  }

  /* cut comes from the exported package configuration, in points from 0 to 100 */
  function tbel_cutPoints() {
    var config = window.TBEL_CONFIG || {};
    var embedded = Number(config.cut);
    var valid = isFinite(embedded) && embedded >= 0 && embedded <= 100 && Math.round(embedded) === embedded;
    return valid ? embedded : 60;
  }

  function tbel_init() {
    if (initialization) {
      return initialization;
    }

    initialization = new Promise(function (resolve) {
      api = tbel_findApi(window);

      if (!api) {
        state = 'error';
        initError = 'SCORM API not found: this page was opened outside an LMS';
        resolve();
        return;
      }

      var started = api.LMSInitialize('');

      if (started !== 'true') {
        state = 'error';
        initError = 'the LMS rejected LMSInitialize: ' + tbel_lastError();
        resolve();
        return;
      }

      learner.name = api.LMSGetValue('cmi.core.student_name') || '';
      learner.id = api.LMSGetValue('cmi.core.student_id') || '';

      if (runningSince === null) {
        runningSince = Date.now();
      }
      state = 'ready';
      resolve();
    });

    return initialization;
  }

  /* ------------------------------------------------------------------ */
  /* public API                                                          */
  /* ------------------------------------------------------------------ */

  function tbel_ready() {
    return state === 'ready';
  }

  function tbel_activity() {
    /* in SCORM the activity is implicit in the session; returns the SCO path */
    return api ? window.location.pathname : '';
  }

  function tbel_user() {
    return { name: learner.name, id: learner.id };
  }

  function tbel_send(score) {
    return new Promise(function (resolve) {
      var value = Number(score);

      if (!isFinite(value) || value < 0 || value > 100 || Math.round(value) !== value) {
        resolve({ ok: false, reason: 'error', detail: 'score must be an integer between 0 and 100' });
        return;
      }

      if (sent) {
        resolve({ ok: false, reason: 'already-sent' });
        return;
      }

      tbel_init().then(function () {
        if (state !== 'ready') {
          resolve({ ok: false, reason: 'error', detail: initError || 'initialization did not complete' });
          return;
        }

        var cut = tbel_cutPoints();
        var passed = value >= cut;

        var time = tbel_time(tbel_elapsed());

        var okMin = tbel_setValue('cmi.core.score.min', 0);
        var okMax = tbel_setValue('cmi.core.score.max', 100);
        var okRaw = tbel_setValue('cmi.core.score.raw', value);
        var okTime = tbel_setValue('cmi.core.session_time', time);
        var okStatus = tbel_setValue('cmi.core.lesson_status', passed ? 'passed' : 'failed');
        var okExit = tbel_setValue('cmi.core.exit', 'normal');
        var okCommit = api.LMSCommit('');
        var okFinish = api.LMSFinish('');

        var failures = [];

        if (!okMin) { failures.push('score.min'); }
        if (!okMax) { failures.push('score.max'); }
        if (!okRaw) { failures.push('score.raw'); }
        if (!okTime) { failures.push('session_time'); }
        if (!okStatus) { failures.push('lesson_status'); }
        if (!okExit) { failures.push('exit'); }
        if (okCommit !== 'true') { failures.push('LMSCommit'); }
        if (okFinish !== 'true') { failures.push('LMSFinish'); }

        if (failures.length) {
          resolve({
            ok: false,
            reason: 'error',
            detail: 'the LMS rejected: ' + failures.join(', ') + ' (' + tbel_lastError() + ')'
          });
          return;
        }

        sent = true;
        resolve({ ok: true, reason: 'sent' });
      });
    });
  }

  /* non-assessed activity: completion only, no score */
  function tbel_finish() {
    return new Promise(function (resolve) {
      if (sent) {
        resolve({ ok: false, reason: 'already-sent' });
        return;
      }

      tbel_init().then(function () {
        if (state !== 'ready') {
          resolve({ ok: false, reason: 'error', detail: initError || 'initialization did not complete' });
          return;
        }

        var time = tbel_time(tbel_elapsed());

        var okTime = tbel_setValue('cmi.core.session_time', time);
        var okStatus = tbel_setValue('cmi.core.lesson_status', 'completed');
        var okExit = tbel_setValue('cmi.core.exit', 'normal');
        var okCommit = api.LMSCommit('');
        var okFinish = api.LMSFinish('');

        var failures = [];

        if (!okTime) { failures.push('session_time'); }
        if (!okStatus) { failures.push('lesson_status'); }
        if (!okExit) { failures.push('exit'); }
        if (okCommit !== 'true') { failures.push('LMSCommit'); }
        if (okFinish !== 'true') { failures.push('LMSFinish'); }

        if (failures.length) {
          resolve({
            ok: false,
            reason: 'error',
            detail: 'the LMS rejected: ' + failures.join(', ') + ' (' + tbel_lastError() + ')'
          });
          return;
        }

        sent = true;
        resolve({ ok: true, reason: 'sent' });
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* activity timer                                                      */
  /* ------------------------------------------------------------------ */

  function tbel_elapsed() {
    return accumulated + (runningSince !== null ? Date.now() - runningSince : 0);
  }

  /* restarts the counter from zero, discarding the time elapsed so far */
  function tbel_restarttime() {
    accumulated = 0;
    if (runningSince !== null) {
      runningSince = Date.now();
    }
  }

  /* pauses the counter; has no effect if it is already paused */
  function tbel_pausetime() {
    if (runningSince !== null) {
      accumulated += Date.now() - runningSince;
      runningSince = null;
    }
  }

  /* resumes a paused counter; has no effect if it is already running */
  function tbel_resumetime() {
    if (runningSince === null) {
      runningSince = Date.now();
    }
  }

  window.tbel_init = tbel_init;
  window.tbel_ready = tbel_ready;
  window.tbel_activity = tbel_activity;
  window.tbel_user = tbel_user;
  window.tbel_send = tbel_send;
  window.tbel_finish = tbel_finish;
  window.tbel_restarttime = tbel_restarttime;
  window.tbel_pausetime = tbel_pausetime;
  window.tbel_resumetime = tbel_resumetime;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tbel_init);
  } else {
    tbel_init();
  }
})();
