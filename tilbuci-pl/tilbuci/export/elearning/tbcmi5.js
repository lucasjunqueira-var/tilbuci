/*
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
(function () {
  'use strict';

  var XAPI_VERSION = '1.0.3';
  var CATEGORY_BASE = 'https://w3id.org/xapi/cmi5/context/categories/';
  var SESSION_EXTENSION = 'https://w3id.org/xapi/cmi5/context/extensions/sessionid';
  var MASTERY_EXTENSION = 'https://w3id.org/xapi/cmi5/context/extensions/masteryscore';

  var query = new URLSearchParams(window.location.search);
  var endpoint = (query.get('endpoint') || '').trim();
  var fetchUrl = (query.get('fetch') || '').trim();
  var registration = (query.get('registration') || '').trim();
  var activityId = (query.get('activityId') || '').trim();

  var actor = null;
  try {
    actor = JSON.parse(query.get('actor') || 'null');
  } catch (e) {
    actor = null;
  }

  var token = null;
  var sessionId = null;
  var grouping = null;
  var masteryScore = null;
  var launchMode = 'Normal';
  var accumulated = 0;
  var runningSince = null;
  var sent = false;
  var state = 'starting';
  var initError = null;
  var initialization = null;

  /* ------------------------------------------------------------------ */
  /* internal helpers                                                    */
  /* ------------------------------------------------------------------ */

  function tbel_uuid() {
    if (window.crypto && window.crypto.randomUUID) {
      return window.crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      var r = (Math.random() * 16) | 0;
      return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });
  }

  function tbel_now() {
    return new Date().toISOString();
  }

  function tbel_duration(milliseconds) {
    return 'PT' + Math.max(0, Math.round(milliseconds / 1000)) + 'S';
  }

  function tbel_baseUrl(path, search) {
    var root = endpoint.replace(/\/+$/, '/');
    var url = root + path.replace(/^\/+/, '');
    return search ? url + '?' + search : url;
  }

  function tbel_agentParam() {
    return encodeURIComponent(JSON.stringify(actor));
  }

  function tbel_headers(withBody) {
    var headers = {
      'X-Experience-API-Version': XAPI_VERSION,
      'Authorization': 'Basic ' + token
    };
    if (withBody) {
      headers['Content-Type'] = 'application/json';
    }
    return headers;
  }

  function tbel_readJson(response) {
    return response.text().then(function (text) {
      try {
        return text ? JSON.parse(text) : {};
      } catch (e) {
        return { error: text };
      }
    });
  }

  function tbel_describeError(body) {
    if (!body) {
      return 'empty response';
    }
    var parts = [];
    if (body.error) {
      parts.push(body.error);
    }
    if (body.message) {
      parts.push(body.message);
    }
    if (body.rule) {
      parts.push('rule ' + body.rule);
    }
    return parts.length ? parts.join(' — ') : JSON.stringify(body);
  }

  /* cut: the LMS value wins; the value embedded at export time is the fallback */
  function tbel_cut() {
    if (typeof masteryScore === 'number' && isFinite(masteryScore)) {
      return masteryScore;
    }
    var config = window.TBEL_CONFIG || {};
    var embedded = Number(config.cut);
    var valid = isFinite(embedded) && embedded >= 0 && embedded <= 100 && Math.round(embedded) === embedded;
    return valid ? embedded / 100 : null;
  }

  function tbel_context(useMoveOn, mastery) {
    var categories = [{ objectType: 'Activity', id: CATEGORY_BASE + 'cmi5' }];

    if (useMoveOn) {
      categories.push({ objectType: 'Activity', id: CATEGORY_BASE + 'moveon' });
    }

    var extensions = {};
    if (sessionId) {
      extensions[SESSION_EXTENSION] = sessionId;
    }
    if (mastery !== null && mastery !== undefined) {
      extensions[MASTERY_EXTENSION] = mastery;
    }

    var context = {
      registration: registration,
      contextActivities: { category: categories },
      extensions: extensions
    };

    if (grouping) {
      context.contextActivities.grouping = [{ objectType: 'Activity', id: grouping }];
    }

    return context;
  }

  function tbel_postStatement(verb, result, options) {
    options = options || {};

    var statement = {
      id: tbel_uuid(),
      actor: actor,
      verb: { id: verb },
      object: { objectType: 'Activity', id: activityId },
      context: tbel_context(options.moveOn === true, options.mastery),
      timestamp: tbel_now()
    };

    if (result) {
      statement.result = result;
    }

    return fetch(tbel_baseUrl('statements'), {
      method: 'POST',
      headers: tbel_headers(true),
      body: JSON.stringify(statement)
    }).then(function (response) {
      return tbel_readJson(response).then(function (body) {
        if (!response.ok) {
          throw new Error(verb.split('/').pop() + ' rejected (' + response.status + '): ' + tbel_describeError(body));
        }
        return body;
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* handshake                                                           */
  /* ------------------------------------------------------------------ */

  function tbel_handshake() {
    if (!endpoint || !fetchUrl || !registration || !activityId || !actor) {
      return Promise.reject(new Error('missing cmi5 launch parameters in the URL'));
    }

    return fetch(fetchUrl, { method: 'POST' })
      .then(function (response) {
        return tbel_readJson(response).then(function (body) {
          if (!response.ok || !body['auth-token']) {
            throw new Error('fetch failed (' + response.status + '): ' + tbel_describeError(body));
          }
          token = body['auth-token'];
        });
      })
      .then(function () {
        /* the AU must read learner preferences before its first statement; 403 is acceptable */
        var url = tbel_baseUrl('agents/profile', 'agent=' + tbel_agentParam() + '&profileId=cmi5LearnerPreferences');
        return fetch(url, { headers: tbel_headers(false) }).catch(function () {
          return null;
        });
      })
      .then(function () {
        var search = 'stateId=LMS.LaunchData'
          + '&activityId=' + encodeURIComponent(activityId)
          + '&agent=' + tbel_agentParam()
          + '&registration=' + encodeURIComponent(registration);

        return fetch(tbel_baseUrl('activities/state', search), { headers: tbel_headers(false) })
          .then(function (response) {
            return tbel_readJson(response).then(function (body) {
              if (!response.ok) {
                return;
              }
              launchMode = body.launchMode || 'Normal';
              if (typeof body.masteryScore === 'number') {
                masteryScore = body.masteryScore;
              }
              var template = body.contextTemplate || {};
              var activities = template.contextActivities || {};
              var groups = activities.grouping || [];
              grouping = groups.length ? groups[0].id : null;
              sessionId = (template.extensions || {})[SESSION_EXTENSION] || null;
            });
          });
      })
      .then(function () {
        if (!sessionId) {
          sessionId = tbel_uuid();
        }
        if (runningSince === null) {
          runningSince = Date.now();
        }
        return tbel_postStatement('http://adlnet.gov/expapi/verbs/initialized', null, {});
      });
  }

  function tbel_init() {
    if (initialization) {
      return initialization;
    }

    initialization = tbel_handshake().then(function () {
      state = 'ready';
    }, function (error) {
      state = 'error';
      initError = error && error.message ? error.message : String(error);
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
    return activityId;
  }

  function tbel_user() {
    if (!actor) {
      return { name: '', id: '' };
    }
    var account = actor.account || {};
    return {
      name: actor.name || account.name || '',
      id: actor.mbox || account.name || ''
    };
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

        if (launchMode === 'Browse' || launchMode === 'Review') {
          resolve({ ok: false, reason: 'read-only' });
          return;
        }

        var cut = tbel_cut();

        if (cut === null) {
          resolve({
            ok: false,
            reason: 'error',
            detail: 'cut unavailable: the LMS published no mastery score and the package has no embedded cut'
          });
          return;
        }

        var scaled = value / 100;
        var passed = scaled >= cut;

        var duration = tbel_duration(tbel_elapsed());
        var verdict = passed
          ? 'http://adlnet.gov/expapi/verbs/passed'
          : 'http://adlnet.gov/expapi/verbs/failed';

        tbel_postStatement('http://adlnet.gov/expapi/verbs/completed',
          { completion: true, duration: duration },
          { moveOn: true })
          .then(function () {
            return tbel_postStatement(verdict, {
              success: passed,
              duration: duration,
              score: { scaled: scaled, raw: value, min: 0, max: 100 }
            }, { moveOn: true, mastery: cut === null ? undefined : cut });
          })
          .then(function () {
            return tbel_postStatement('http://adlnet.gov/expapi/verbs/terminated',
              { duration: duration }, {});
          })
          .then(function () {
            sent = true;
            resolve({ ok: true, reason: 'sent' });
          }, function (error) {
            resolve({ ok: false, reason: 'error', detail: error && error.message ? error.message : String(error) });
          });
      });
    });
  }

  /* non-assessed activity: completion only, no score and no verdict */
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

        if (launchMode === 'Browse' || launchMode === 'Review') {
          resolve({ ok: false, reason: 'read-only' });
          return;
        }

        var duration = tbel_duration(tbel_elapsed());

        tbel_postStatement('http://adlnet.gov/expapi/verbs/completed',
          { completion: true, duration: duration },
          { moveOn: true })
          .then(function () {
            return tbel_postStatement('http://adlnet.gov/expapi/verbs/terminated',
              { duration: duration }, {});
          })
          .then(function () {
            sent = true;
            resolve({ ok: true, reason: 'sent' });
          }, function (error) {
            resolve({ ok: false, reason: 'error', detail: error && error.message ? error.message : String(error) });
          });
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
