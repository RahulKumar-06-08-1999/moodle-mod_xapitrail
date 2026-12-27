// SPDX-License-Identifier: GPL-3.0-or-later
'use strict';

const params = new URLSearchParams(location.search);
const form = document.querySelector('form');
const statusLine = document.querySelector('#status');

async function start() {
    const endpoint = new URL(params.get('endpoint'));
    const match = endpoint.pathname.match(/^(.*)\/mod\/xapitrail\/xapi\.php\/(\d+)\/[a-f0-9]{48}\/$/);
    if (endpoint.origin !== location.origin || !match) {
        throw new Error('Open this package from the Moodle activity.');
    }
    const back = document.querySelector('#return');
    back.href = match[1] + '/mod/xapitrail/view.php?id=' + match[2];
    back.hidden = false;
    const actor = JSON.parse(params.get('actor'));
    const registration = params.get('registration');
    const activity = params.get('activity_id');
    const state = new URL('activities/state', endpoint);
    state.search = new URLSearchParams({agent: JSON.stringify(actor), registration, activityId: activity, stateId: 'handover'});
    const headers = {'Content-Type': 'application/json', 'X-Experience-API-Version': '1.0.3'};
    const saved = await fetch(state, {headers});
    if (saved.ok) {
        const {choice} = await saved.json();
        if (['short', 'specific'].includes(choice)) {
            form.elements.answer.value = choice;
            statusLine.textContent = 'Your saved choice has been restored.';
        }
    } else if (saved.status !== 404) {
        throw new Error('Could not read your checkpoint. Reopen the activity to retry.');
    }

    async function save() {
        const response = await fetch(state, {method: 'PUT', headers, body: JSON.stringify({choice: form.elements.answer.value})});
        if (!response.ok) {
            throw new Error('Could not save the checkpoint. Reopen the activity and try again.');
        }
    }
    document.querySelector('#save').addEventListener('click', async () => {
        if (!form.reportValidity()) {
            return;
        }
        try {
            await save();
            statusLine.textContent = 'Checkpoint saved. You can return later.';
        } catch (error) {
            statusLine.textContent = error.message;
        }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const passed = form.elements.answer.value === 'specific';
        try {
            await save();
            const verb = passed ? 'passed' : 'attempted';
            const statement = {actor, verb: {id: 'http://adlnet.gov/expapi/verbs/' + verb},
                object: {id: activity}, context: {registration}, result: {success: passed, score: {scaled: Number(passed)}}};
            const response = await fetch(new URL('statements', endpoint), {method: 'POST', headers, body: JSON.stringify(statement)});
            if (!response.ok) {
                throw new Error('Could not record your result. Reopen the activity and try again.');
            }
            statusLine.textContent = passed ? 'Passed. Your handover names an owner and a deadline.' :
                'Try again. Include who owns the next action and when it is due.';
        } catch (error) {
            statusLine.textContent = error.message;
        }
    });
}
form.addEventListener('submit', event => event.preventDefault());
start().catch(error => { statusLine.textContent = error.message; });
