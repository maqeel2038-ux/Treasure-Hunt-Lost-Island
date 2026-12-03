
/*
 * TREASURE HUNT: THE LOST ISLAND
 * Handles gameplay, API requests, timers, answers and hints.
 */

(() => {
    // Shared selectors and API request helper.
    const $ = selector => document.querySelector(selector);
    const csrf = $('meta[name=csrf]').content;

    const api = async (url, data = {}) => {
        const form = new FormData();

        for (const key in data) {
            form.append(key, data[key]);
        }

        form.append('csrf', csrf);

        try {
            const response = await fetch(url, {
                method: 'POST',
                body: form
            });

            return await response.json();
        } catch (error) {
            return {
                ok: false,
                error: 'Network error. Try again.'
            };
        }
    };

    // Current challenge and timer state.
    let cur = null;
    let tmr = null;
    let end = 0;
    let limit = 1;
    let busy = false;

    // Update the player statistics.
    const hud = state => {
        if (!state) return;

        $('#h-score').textContent = state.score;
        $('#h-coins').textContent = state.coins;
        $('#h-en').style.width = state.energy + '%';
        $('#h-ent').textContent = state.energy;
    };

    // Display temporary notifications.
    const toast = (message, type = '') => {
        const t = $('#toast');

        t.textContent = message;
        t.className = 'toast on ' + type;

        clearTimeout(toast.i);
        toast.i = setTimeout(() => {
            t.className = 'toast';
        }, 3500);
    };

    // Display an unlocked challenge hint.
    const showHint = hint => {
        $('#hintText').textContent = 'Hint: ' + hint;
        $('#hintText').hidden = false;
        $('#hintZone').hidden = true;
        $('#hintBox').hidden = true;
    };

    // Close the challenge modal and stop the timer.
    function close() {
        clearInterval(tmr);
        $('#modal').classList.remove('on');
        cur = null;
    }

    // Update the countdown timer.
    function tick() {
        const remaining = Math.max(0, Math.ceil((end - Date.now()) / 1000));

        $('#m-time').textContent = remaining;
        $('#m-bar').style.width = (remaining / limit * 100) + '%';

        if (remaining <= 0) {
            clearInterval(tmr);
            finishTimeout();
        }
    }

    // Submit the challenge when time runs out.
    async function finishTimeout() {
        await new Promise(resolve => setTimeout(resolve, 2200));

        const id = cur;
        if (!id) return;

        const result = await api('/TreasureHunt/api/answer.php', {
            id,
            timeout: 1
        });

        if (result.ok) {
            hud(result.state);
            toast('Time ran out. You lost 10 energy.', 'bad');
            close();
        } else {
            $('#m-fb').textContent = result.error;
        }
    }

    // Start a new challenge.

async function open(id) {
    let result = await api('/TreasureHunt/api/start.php', { id });

    if (!result.ok && result.error.includes('Not enough energy')) {
        const recover = confirm(
            'Your energy is too low!\n\n' +
            'Recover energy to 100 for 50 coins?'
        );

        if (!recover) return;

        result = await api('/TreasureHunt/api/start.php', {
            action: 'recover'
        });

        if (!result.ok) {
            toast(result.error, 'bad');
            return;
        }

        hud(result.state);
        toast('Energy recovered to 100! 50 coins deducted.', 'good');

        // Start the challenge again.
        result = await api('/TreasureHunt/api/start.php', { id });
    }

    if (!result.ok) {
        toast(result.error, 'bad');
        return;
    }

    hud(result.state);

    cur = id;
    limit = result.limit;
    end = Date.now() + result.seconds * 1000;

    $('#m-type').textContent = result.type;
    $('#m-diff').textContent = result.diff;
    $('#m-pts').textContent = result.pts + ' pts';
    $('#m-q').textContent = result.q;

    $('#m-ans').value = '';
    $('#m-fb').textContent = '';
    $('#hFb').textContent = '';

    $('#hintBox').hidden = true;
    $('#hintZone').hidden = false;
    $('#hintText').hidden = true;

    if (result.hint) {
        showHint(result.hint);
    }

    $('#modal').classList.add('on');
    $('#m-ans').focus();

    clearInterval(tmr);
    tmr = setInterval(tick, 250);
    tick();
}


    // Submit and process the player's answer.
    async function answer() {
        if (!cur || busy) return;

        busy = true;

        const id = cur;
        const result = await api('/TreasureHunt/api/answer.php', {
            id,
            answer: $('#m-ans').value
        });

        busy = false;

        if (!result.ok) {
            $('#m-fb').textContent = result.error;
            return;
        }

        hud(result.state);

        if (result.result === 'correct') {
            const marker = document.querySelector('.mk[data-id="' + id + '"]');

            if (marker) {
                marker.classList.add('done');
            }

            toast(
                'Treasure found! +' + result.points +
                ' points, +' + result.coins + ' coins' +
                (result.hint_used ? ' (hint used)' : '') +
                (result.ultimate
                    ? '. You discovered the ULTIMATE TREASURE: +100 points, +200 coins!'
                    : ''),
                'good'
            );

            close();

            if (result.state.score >= 100 || result.state.score >= 250) {
                toast('Check the map: new islands may be unlocked.', 'good');
            }

        } else if (result.result === 'wrong') {
            $('#m-fb').textContent = 'Not quite. You lost 10 energy. Try again.';

            if (result.over) {
                toast('Out of energy. Rest a while: it refills 1 per minute.', 'bad');
                close();
            }

        } else {
            toast('Time ran out.', 'bad');
            close();
        }
    }

    // Request a Banana puzzle to unlock a challenge hint.
    async function hint(action) {
        const id = cur;
        if (!id) return;

        $('#bHint').disabled = true;

        const result = await api('/TreasureHunt/api/hint.php', {
            id,
            act: action
        });

        $('#bHint').disabled = false;

        if (!result.ok) {
            $('#m-fb').textContent = result.error;
            return;
        }

        if (result.unlocked) {
            showHint(result.hint);
            return;
        }

        $('#hImg').src = result.img;
        $('#hAns').value = '';
        $('#hFb').textContent = '';

        $('#hintBox').hidden = false;
        $('#hintZone').hidden = true;
    }

    // Check the Banana puzzle answer.
    async function check() {
        const result = await api('/TreasureHunt/api/hint.php', {
            id: cur,
            act: 'check',
            answer: $('#hAns').value
        });

        if (!result.ok) {
            $('#hFb').textContent = result.error;
            return;
        }

        if (result.correct) {
            showHint(result.hint);
        } else {
            $('#hFb').textContent =
                'Not the right number. The hint stays locked. Try again or get a new puzzle.';
        }
    }

    // Connect interface buttons to gameplay actions.
    document.querySelectorAll('.mk').forEach(button => {
        button.onclick = () => {
            if (button.classList.contains('done')) {
                toast('You already collected this treasure.');
            } else {
                open(button.dataset.id);
            }
        };
    });

    $('#bAns').onclick = answer;

    $('#m-ans').onkeydown = event => {
        if (event.key === 'Enter') answer();
    };

    $('#bHint').onclick = () => hint('get');
    $('#bHNew').onclick = () => hint('new');
    $('#bHChk').onclick = check;

    $('#hAns').onkeydown = event => {
        if (event.key === 'Enter') check();
    };

    $('#bClose').onclick = close;
})();
