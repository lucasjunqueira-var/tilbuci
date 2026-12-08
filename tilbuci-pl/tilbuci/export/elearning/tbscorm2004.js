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
  var platformCut = null;

  /* ------------------------------------------------------------------ */
  /* internal helpers                                                    */
  /* ------------------------------------------------------------------ */

  function tbel_findApi(target) {
    var hops = 0;

    while (target && hops < 10) {
      try {
        if (target.API_1484_11 && typeof target.API_1484_11.Initialize === 'function') {
          return target.API_1484_11;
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

  /* ISO 8601 duration as accepted by SCORM 2004: PTnHnMnS */
  function tbel_time(milliseconds) {
    var total = Math.max(0, Math.floor(milliseconds / 1000));
    var hours = Math.floor(total / 3600);
    var rest = total - hours * 3600;
    var minutes = Math.floor(rest / 60);
    var seconds = rest - minutes * 60;

    return 'PT' + hours + 'H' + minutes + 'M' + seconds + 'S';
  }

  function tbel_lastError() {
    var code = api.GetLastError();
    return code + ' — ' + api.GetErrorString(code);
  }

  function tbel_setValue(element, value) {
    return api.SetValue(element, String(value)) === 'true';
  }

  /* cut: the value published by the LMS wins; the embedded one is the fallback */
  function tbel_cut() {
    if (typeof platformCut === 'number' && isFinite(platformCut)) {
      return platformCut;
    }
    var config = window.TBEL_CONFIG || {};
    var embedded = Number(config.cut);
    var valid = isFinite(embedded) && embedded >= 0 && embedded <= 100 && Math.round(embedded) === embedded;
    return valid ? embedded / 100 : 0.6;
  }

  function tbel_init() {
    if (initialization) {
      return initialization;
    }

    initialization = new Promise(function (resolve) {
      api = tbel_findApi(window);

      if (!api) {
        state = 'error';
        initError = 'API_1484_11 not found: this page was opened outside an LMS';
        resolve();
        return;
      }

      var started = api.Initialize('');

      if (started !== 'true') {
        state = 'error';
        initError = 'the LMS rejected Initialize: ' + tbel_lastError();
        resolve();
        return;
      }

      learner.name = api.GetValue('cmi.learner_name') || '';
      learner.id = api.GetValue('cmi.learner_id') || '';

      var published = api.GetValue('cmi.scaled_passing_score');
      var parsed = Number(published);

      if (published !== '' && published !== 'unknown' && isFinite(parsed) && parsed >= 0 && parsed <= 1) {
        platformCut = parsed;
      }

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
    /* in SCORM the activity is implicit in the session */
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

        var cut = tbel_cut();
        var scaled = value / 100;
        var passed = scaled >= cut;

        var time = tbel_time(tbel_elapsed());

        var okMin = tbel_setValue('cmi.score.min', 0);
        var okMax = tbel_setValue('cmi.score.max', 100);
        var okRaw = tbel_setValue('cmi.score.raw', value);
        var okScaled = tbel_setValue('cmi.score.scaled', scaled.toFixed(2));
        var okTime = tbel_setValue('cmi.session_time', time);
        var okCompletion = tbel_setValue('cmi.completion_status', 'completed');
        var okSuccess = tbel_setValue('cmi.success_status', passed ? 'passed' : 'failed');
        var okExit = tbel_setValue('cmi.exit', 'normal');
        var okCommit = api.Commit('');
        var okFinish = api.Terminate('');

        var failures = [];

        if (!okMin) { failures.push('score.min'); }
        if (!okMax) { failures.push('score.max'); }
        if (!okRaw) { failures.push('score.raw'); }
        if (!okScaled) { failures.push('score.scaled'); }
        if (!okTime) { failures.push('session_time'); }
        if (!okCompletion) { failures.push('completion_status'); }
        if (!okSuccess) { failures.push('success_status'); }
        if (!okExit) { failures.push('exit'); }
        if (okCommit !== 'true') { failures.push('Commit'); }
        if (okFinish !== 'true') { failures.push('Terminate'); }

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

  /* non-assessed activity: completion only, no score and no success status */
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

        var okTime = tbel_setValue('cmi.session_time', time);
        var okCompletion = tbel_setValue('cmi.completion_status', 'completed');
        var okExit = tbel_setValue('cmi.exit', 'normal');
        var okCommit = api.Commit('');
        var okFinish = api.Terminate('');

        var failures = [];

        if (!okTime) { failures.push('session_time'); }
        if (!okCompletion) { failures.push('completion_status'); }
        if (!okExit) { failures.push('exit'); }
        if (okCommit !== 'true') { failures.push('Commit'); }
        if (okFinish !== 'true') { failures.push('Terminate'); }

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
