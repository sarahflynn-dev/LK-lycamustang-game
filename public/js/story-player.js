/*
 * Story Mode's player screen. It shows whatever page the server sends and asks for the next one.
 * The page editor and effects library use it too, with the "still" option, to preview a single scene.
 */
(function() {
    const FADE = 900;
    const TYPE_DELAY = 24;
    const MUTE_KEY = 'storyMuted';
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    /** Makes an element. Text is always plain text, so nothing written in a story can run as code. */
    function make(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text != null) node.textContent = text;
        if (tag == 'button') node.type = 'button';
        return node;
    }

    function icon(name) {
        const node = make('i', 'fas fa-' + name);
        node.setAttribute('aria-hidden', 'true');
        return node;
    }

    /** Browsers can refuse to save settings, such as in private windows. The mute button still works for the visit. */
    function loadMute() {
        try {
            return localStorage.getItem(MUTE_KEY) == '1';
        } catch (e) {
            return false;
        }
    }

    function saveMute(isMuted) {
        try {
            localStorage.setItem(MUTE_KEY, isMuted ? '1' : '0');
        } catch (e) { /* nothing to do */ }
    }

    /**********************************************************************************************
        SOUND
    **********************************************************************************************/

    class Sound {
        constructor() {
            this.isMuted = loadMute();
            this.track = null;
            this.playing = new Set();
            document.addEventListener('visibilitychange', () => {
                if (!this.track) return;
                document.hidden ? this.track.audio.pause() : this.play(this.track.audio);
            });
        }

        play(audio) {
            const promise = audio.play();
            if (promise) promise.catch(() => {});
        }

        mute(isMuted) {
            this.isMuted = isMuted;
            this.playing.forEach(audio => audio.muted = isMuted);
            saveMute(isMuted);
        }

        /** Keeps the same track going, or fades it out and begins another. */
        setMusic(music) {
            if ((this.track && this.track.id) == (music && music.id)) return;
            if (this.track) this.fade(this.track, 0);
            this.track = null;
            if (!music) return;

            const audio = new Audio(music.url);
            audio.loop = true;
            audio.muted = this.isMuted;
            audio.volume = 0;
            this.playing.add(audio);
            this.track = { id: music.id, audio: audio };
            this.play(audio);
            this.fade(this.track, music.volume / 100);
        }

        fade(track, to) {
            const audio = track.audio;
            const from = audio.volume;
            const start = Date.now();
            clearInterval(track.timer);
            track.timer = setInterval(() => {
                const done = Math.min(1, (Date.now() - start) / FADE);
                audio.volume = Math.min(1, Math.max(0, from + (to - from) * done));
                if (done < 1) return;
                clearInterval(track.timer);
                if (!to && this.track !== track) {
                    audio.pause();
                    this.playing.delete(audio);
                }
            }, 40);
        }

        playOnce(sound) {
            const audio = new Audio(sound.url);
            audio.muted = this.isMuted;
            audio.volume = sound.volume / 100;
            this.playing.add(audio);
            audio.addEventListener('ended', () => this.playing.delete(audio));
            this.play(audio);
        }
    }

    /**********************************************************************************************
        EFFECTS
    **********************************************************************************************/

    const random = (from, to) => from + Math.random() * (to - from);

    /**
     * Effects made of many small moving parts. "count" is for a full-size scene at the highest amount.
     * x and y run from 0 to 1 across the scene, and sizes are for a scene 1000 pixels wide.
     */
    const PARTICLES = {
        sparkle: {
            count: 90,
            make: () => ({ size: random(4, 13), vx: 0, vy: 0, life: random(.4, .9) }),
            draw(c, p, time) {
                const shine = Math.max(0, Math.sin(time * p.life * 2 + p.phase));
                const r = p.r * shine;
                c.globalAlpha = shine;
                c.beginPath();
                for (let i = 0; i < 8; i++) {
                    const length = i % 2 ? r * .18 : r;
                    c.lineTo(p.px + Math.cos(i * Math.PI / 4) * length, p.py + Math.sin(i * Math.PI / 4) * length);
                }
                c.fill();
            },
        },
        rain: {
            count: 260,
            make: () => ({ size: random(14, 30), vx: -.12, vy: random(1.1, 1.7), alpha: random(.25, .6) }),
            draw(c, p) {
                c.globalAlpha = p.alpha;
                c.lineWidth = Math.max(1, p.r * .06);
                c.beginPath();
                c.moveTo(p.px, p.py);
                c.lineTo(p.px + p.r * .1, p.py - p.r);
                c.stroke();
            },
        },
        fuwa: {
            count: 46,
            make: () => ({ size: random(10, 46), vx: 0, vy: random(-.07, -.025), sway: .02, alpha: random(.2, .55) }),
            draw(c, p) {
                const glow = c.createRadialGradient(p.px, p.py, 0, p.px, p.py, p.r);
                glow.addColorStop(0, c.fillStyle);
                glow.addColorStop(.55, c.fillStyle);
                glow.addColorStop(1, 'transparent');
                c.globalAlpha = p.alpha;
                c.save();
                c.fillStyle = glow;
                c.beginPath();
                c.arc(p.px, p.py, p.r, 0, 7);
                c.fill();
                c.restore();
            },
        },
        snow: {
            count: 170,
            make: () => ({ size: random(2, 6), vx: -.01, vy: random(.06, .16), sway: .018, alpha: random(.5, .95) }),
            draw(c, p) {
                c.globalAlpha = p.alpha;
                c.beginPath();
                c.arc(p.px, p.py, p.r, 0, 7);
                c.fill();
            },
        },
        petals: {
            count: 60,
            make: () => ({ size: random(8, 16), vx: random(-.09, -.03), vy: random(.07, .15), sway: .025, alpha: random(.6, .95) }),
            draw(c, p, time) {
                c.globalAlpha = p.alpha;
                c.save();
                c.translate(p.px, p.py);
                c.rotate(p.phase + time * .8);
                c.scale(1, .35 + .45 * Math.abs(Math.sin(time + p.phase)));
                c.beginPath();
                c.moveTo(0, -p.r);
                c.quadraticCurveTo(p.r * .9, -p.r * .2, 0, p.r);
                c.quadraticCurveTo(-p.r * .9, -p.r * .2, 0, -p.r);
                c.fill();
                c.restore();
            },
        },
        fireflies: {
            count: 50,
            make: () => ({ size: random(5, 11), vx: random(-.02, .02), vy: random(-.02, .02), sway: .03, life: random(.4, 1) }),
            draw(c, p, time) {
                const shine = Math.max(0, Math.sin(time * p.life + p.phase));
                c.globalAlpha = shine * .3;
                c.beginPath();
                c.arc(p.px, p.py, p.r, 0, 7);
                c.fill();
                c.globalAlpha = shine;
                c.beginPath();
                c.arc(p.px, p.py, p.r * .3, 0, 7);
                c.fill();
            },
        },
    };

    const pace = effect => .25 + effect.speed / 100 * 1.5;

    class ParticleLayer {
        constructor(node, effect) {
            this.kind = PARTICLES[effect.type];
            this.effect = effect;
            this.canvas = make('canvas');
            node.appendChild(this.canvas);
            this.context = this.canvas.getContext('2d');
            this.parts = [];
            this.time = 0;
            this.last = null;
            this.observer = new ResizeObserver(() => this.resize());
            this.observer.observe(node);
            this.node = node;
            this.resize();
            this.tick = this.tick.bind(this);
            this.frame = requestAnimationFrame(this.tick);
        }

        resize() {
            const scale = Math.min(window.devicePixelRatio || 1, 1.5);
            this.canvas.width = Math.max(1, this.node.clientWidth * scale);
            this.canvas.height = Math.max(1, this.node.clientHeight * scale);

            // Narrow screens need fewer, or they look crowded
            const count = Math.ceil(this.kind.count * this.effect.amount / 100 * Math.min(1, .35 + this.node.clientWidth / 1400));
            while (this.parts.length < count) this.parts.push(Object.assign({ x: Math.random(), y: Math.random(), phase: random(0, 6.28) }, this.kind.make()));
            this.parts.length = count;
            if (calm.matches) this.draw(0);
        }

        tick(now) {
            const step = this.last ? Math.min(.05, (now - this.last) / 1000) : 0;
            this.last = now;
            this.draw(step * pace(this.effect));
            if (!calm.matches) this.frame = requestAnimationFrame(this.tick);
        }

        draw(step) {
            const c = this.context;
            const width = this.canvas.width;
            const height = this.canvas.height;
            // Phones are narrow, so sizes don't shrink all the way with them
            const size = Math.max(.6 * Math.min(window.devicePixelRatio || 1, 1.5), width / 1000);
            this.time += step;
            c.clearRect(0, 0, width, height);
            c.fillStyle = c.strokeStyle = this.effect.color;
            this.parts.forEach(p => {
                p.x += p.vx * step;
                p.y += p.vy * step;
                // Whatever leaves one side comes back on the other
                if (p.y > 1.08 || p.y < -.08) {
                    p.y = p.y > 1 ? -.08 : 1.08;
                    p.x = Math.random();
                }
                if (p.x > 1.08) p.x = -.08;
                if (p.x < -.08) p.x = 1.08;
                p.px = (p.x + (p.sway || 0) * Math.sin(this.time * .9 + p.phase)) * width;
                p.py = p.y * height;
                p.r = p.size * size;
                this.kind.draw(c, p, this.time);
            });
            c.globalAlpha = 1;
        }

        remove() {
            cancelAnimationFrame(this.frame);
            this.observer.disconnect();
        }
    }

    /** Draws one effect from the library. Built-in ones that aren't particles are made in story.css. */
    function makeEffect(effect) {
        const node = make('div', 'story-effect is-' + effect.type + (effect.type == 'image' ? ' moves-' + effect.motion : ''));
        node.style.setProperty('--effect-color', effect.color);
        node.style.setProperty('--effect-amount', effect.amount / 100);
        node.style.setProperty('--effect-strength', effect.opacity / 100);
        node.style.setProperty('--effect-pace', 1 / pace(effect));
        if (effect.type == 'image') {
            // Two copies side by side, so a scrolling image never shows a gap
            const strip = make('div', 'story-effect-strip');
            for (let i = 0; i < (effect.motion == 'scroll' ? 2 : 1); i++) {
                const image = make('img');
                image.alt = '';
                image.src = effect.url;
                strip.appendChild(image);
            }
            node.appendChild(strip);
        }
        return node;
    }

    /**********************************************************************************************
        PLAYER
    **********************************************************************************************/

    class StoryPlayer {
        /**
         * Options: playUrl, advanceUrl, logUrl, exitUrl, startLabel, onState, and still for showing single scenes.
         */
        constructor(root, options) {
            this.options = options;
            this.root = root;
            this.effects = new Map();
            this.slots = {};
            this.build();
            if (!options.still) {
                this.sound = new Sound();
                this.buildTools();
                this.showCover();
            }
        }

        build() {
            this.stage = make('div', 'story-stage');
            this.background = make('div', 'story-background');
            this.sprites = make('div', 'story-sprites');
            this.effectLayer = make('div', 'story-effects');
            this.ui = make('div', 'story-ui');
            this.actions = make('div', 'story-actions-area');
            this.dialogue = make('div', 'story-dialogue');
            this.name = make('div', 'story-name');
            this.text = make('div', 'story-text');
            this.next = make('button', 'story-next');
            this.dialogue.append(this.name, this.text, this.next);
            this.ui.append(this.actions, this.dialogue);
            this.stage.append(this.background, this.sprites, this.effectLayer, this.ui);
            this.root.replaceChildren(this.stage);
            this.ui.hidden = true;

            if (this.options.still) {
                this.next.disabled = true;
                return;
            }
            this.next.addEventListener('click', () => this.proceed());
            // Clicking anywhere on the scene works too
            this.stage.addEventListener('click', e => {
                if (!e.target.closest('button, a, .story-panel')) this.proceed();
            });
        }

        buildTools() {
            const tools = make('div', 'story-tools');
            this.muteButton = make('button');
            this.muteButton.addEventListener('click', () => {
                this.sound.mute(!this.sound.isMuted);
                this.showMute();
            });
            const log = make('button');
            log.append(icon('history'));
            log.title = 'What you\'ve read so far';
            log.setAttribute('aria-label', log.title);
            log.hidden = true;
            log.addEventListener('click', () => this.toggleLog());
            this.logButton = log;
            tools.append(log, this.muteButton);
            this.stage.append(tools);
            this.showMute();
        }

        showMute() {
            this.muteButton.replaceChildren(icon(this.sound.isMuted ? 'volume-mute' : 'volume-up'));
            this.muteButton.title = this.sound.isMuted ? 'Unmute' : 'Mute';
            this.muteButton.setAttribute('aria-label', this.muteButton.title);
        }

        /******************************************************************************************
            SCENES
        ******************************************************************************************/

        /** Shows a page's picture, sprites, effects and dialogue. */
        showScene(scene) {
            this.showBackground(scene.background);
            Object.keys({ left: 1, center: 1, right: 1 }).forEach(position => {
                this.showSprite(position, (scene.sprites || []).find(sprite => sprite.position == position), scene.speaker);
            });
            this.showEffects(scene.effects || []);

            const action = scene.action;
            this.ui.hidden = !action && !scene.text && !scene.speaker;
            this.stage.classList.toggle('is-busy', false);
            this.showDialogue(scene);
            if (this.options.still && action) this.showActions(action);
        }

        showBackground(url) {
            if (this.backgroundUrl === url) return;
            this.backgroundUrl = url;
            const old = Array.from(this.background.children);
            if (url) {
                const image = make('img');
                image.alt = '';
                image.src = url;
                this.background.append(image);
            }
            // The new picture fades in over the old one
            setTimeout(() => old.forEach(node => node.remove()), this.options.still ? 0 : 700);
        }

        showSprite(position, sprite, speaker) {
            const old = this.slots[position];
            if (!sprite) {
                if (old) {
                    old.node.classList.add('is-leaving');
                    setTimeout(() => old.node.remove(), 350);
                }
                delete this.slots[position];
                return;
            }

            let slot = old;
            if (!slot) {
                slot = { node: make('div', 'story-sprite is-' + position), image: make('img') };
                slot.mover = make('div', 'story-sprite-mover');
                slot.mover.append(slot.image);
                slot.node.append(slot.mover);
                this.sprites.append(slot.node);
                this.slots[position] = slot;
            }
            if (slot.url != sprite.url) {
                slot.url = sprite.url;
                slot.image.src = sprite.url;
            }
            slot.image.alt = sprite.name || '';
            slot.image.classList.toggle('is-flipped', !!sprite.flipped);
            slot.node.classList.toggle('is-quiet', !!speaker && speaker.position != position);

            // Taking the animation off and measuring makes it play again even if it's the same one as last time
            const animation = sprite.animation ? ' story-animate-' + sprite.animation : '';
            const key = sprite.animation + sprite.url;
            if (!this.options.still || slot.key != key) {
                slot.mover.className = 'story-sprite-mover';
                void slot.mover.offsetWidth;
                slot.mover.className += animation;
                slot.key = key;
            }
        }

        showEffects(effects) {
            const wanted = new Map(effects.map(effect => [JSON.stringify(effect), effect]));
            this.effects.forEach((layer, key) => {
                if (wanted.has(key)) return;
                this.effects.delete(key);
                layer.node.classList.remove('is-on');
                setTimeout(() => {
                    if (layer.particles) layer.particles.remove();
                    layer.node.remove();
                }, this.options.still ? 0 : FADE);
            });
            wanted.forEach((effect, key) => {
                if (this.effects.has(key)) return;
                const layer = { node: makeEffect(effect) };
                this.effectLayer.append(layer.node);
                if (PARTICLES[effect.type]) layer.particles = new ParticleLayer(layer.node, effect);
                this.effects.set(key, layer);
                void layer.node.offsetWidth;
                layer.node.classList.add('is-on');
            });
        }

        showDialogue(scene) {
            const speaker = scene.speaker;
            this.dialogue.className = 'story-dialogue' + (speaker ? ' has-tail is-' + speaker.position : '') + (scene.text ? '' : ' is-empty');
            this.dialogue.style.setProperty('--speaker-color', speaker ? speaker.color : '');
            this.name.textContent = speaker ? speaker.name : '';
            this.name.hidden = !speaker;
            this.actions.replaceChildren();
            this.setNext('Continue');

            clearInterval(this.typing);
            this.typing = null;
            const letters = Array.from(scene.text || '');
            if (this.options.still || calm.matches || !letters.length) {
                this.text.textContent = scene.text || '';
                this.finishTyping = null;
                if (!this.options.still) this.showActions(scene.action);
                return;
            }

            // The rest of the text is there from the start, just see-through. The box never jumps, and screen readers get all of it.
            const shown = make('span');
            const rest = make('span', 'story-text-rest', scene.text);
            this.text.replaceChildren(shown, rest);
            this.text.scrollTop = 0;
            let count = 0;
            this.finishTyping = () => {
                clearInterval(this.typing);
                this.typing = this.finishTyping = null;
                this.text.textContent = scene.text;
                this.showActions(scene.action);
            };
            this.typing = setInterval(() => {
                count++;
                shown.textContent = letters.slice(0, count).join('');
                rest.textContent = letters.slice(count).join('');
                const overflow = shown.getBoundingClientRect().bottom - this.text.getBoundingClientRect().bottom;
                if (overflow > 0) this.text.scrollTop += overflow;
                if (count >= letters.length) this.finishTyping();
            }, TYPE_DELAY);
        }

        setNext(label) {
            this.next.replaceChildren(document.createTextNode(label + ' '), icon('caret-right'));
        }

        showActions(action) {
            this.action = action;
            this.actions.replaceChildren();
            this.next.hidden = !!action && action.type == 'choices';
            if (!action) return;

            if (action.type == 'choices') {
                action.choices.forEach(choice => {
                    const button = make('button', 'story-choice');
                    button.append(make('span', null, choice.text));
                    if (choice.needs) {
                        const needs = make('small', null, ' ' + choice.needs);
                        needs.prepend(icon('lock'));
                        button.append(needs);
                        button.disabled = true;
                    } else if (choice.cost) {
                        button.append(make('small', null, choice.cost));
                    }
                    if (!this.options.still) button.addEventListener('click', () => this.advance(choice.id));
                    this.actions.append(button);
                });
            } else if (action.type == 'collect' || action.type == 'skip') {
                const found = make('div', 'story-found');
                if (action.image) {
                    const image = make('img');
                    image.alt = '';
                    image.src = action.image;
                    found.append(image);
                }
                found.append(make('strong', null, action.name));
                if (action.reason) found.append(make('small', null, action.reason));
                this.actions.append(found);
                this.setNext(action.type == 'collect' ? 'Collect' : 'Skip');
            }
            if (!this.options.still && !this.next.hidden && !this.panel) this.next.focus({ preventScroll: true });
        }

        /******************************************************************************************
            PLAYING
        ******************************************************************************************/

        async request(url, data) {
            if (this.isBusy) return null;
            this.isBusy = true;
            this.stage.classList.add('is-busy');
            this.showNotice(null);
            try {
                const response = await fetch(url, {
                    method: data ? 'POST' : 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: data ? JSON.stringify(data) : undefined,
                });
                const result = await response.json().catch(() => null);
                if (response.ok && result) return result;
                this.showNotice(response.status == 422 && result && result.error ? result.error : 'Something went wrong. Your place is saved, so please refresh the page and try again.');
            } catch (e) {
                this.showNotice('We couldn\'t reach the site. Check your connection and try again.');
            } finally {
                this.isBusy = false;
                this.stage.classList.remove('is-busy');
            }
            return null;
        }

        showNotice(message) {
            if (this.notice) this.notice.remove();
            this.notice = null;
            if (!message) return;
            this.notice = make('div', 'story-notice', message);
            this.notice.setAttribute('role', 'alert');
            this.stage.append(this.notice);
        }

        async play() {
            await this.show(await this.request(this.options.playUrl, {}));
        }

        /** Continue, or finish the text if it's still typing. */
        proceed() {
            if (this.panel || this.ui.hidden) return;
            if (this.finishTyping) return this.finishTyping();
            if (this.action && this.action.type != 'choices') this.advance();
        }

        async advance(choice) {
            await this.show(await this.request(this.options.advanceUrl, { playthrough: this.playthrough, version: this.version, choice: choice || null }));
        }

        async show(state) {
            if (!state) return;
            const isSame = this.version === state.version && this.playthrough === state.playthrough;
            this.playthrough = state.playthrough;
            this.version = state.version;
            if (this.options.onState) this.options.onState(state);
            if (isSame && !this.panel) return;

            if (state.status != 'page') {
                this.ui.hidden = this.logButton.hidden = true;
                this.action = null;
                this.sound.setMusic(null);
                this.showEffects([]);
                if (state.status == 'art') return this.showArt(state.art);
                return state.status == 'ending' ? this.showEnding(state.ending) : this.showWaiting();
            }

            // Load the pictures first, so nothing pops in late
            this.isBusy = true;
            await this.preload([state.background].concat(state.sprites.map(sprite => sprite.url)));
            this.isBusy = false;
            this.closePanel();
            this.sound.setMusic(state.music);
            if (state.sound) this.sound.playOnce(state.sound);
            this.showScene(state);
            this.logButton.hidden = false;
        }

        preload(urls) {
            const loads = urls.filter(Boolean).map(url => new Promise(resolve => {
                const image = new Image();
                image.onload = image.onerror = resolve;
                image.src = url;
            }));
            return Promise.race([Promise.all(loads), new Promise(resolve => setTimeout(resolve, 4000))]);
        }

        /******************************************************************************************
            PANELS
        ******************************************************************************************/

        openPanel(className) {
            this.closePanel();
            this.panel = make('div', 'story-panel ' + className);
            this.stage.append(this.panel);
            return this.panel;
        }

        closePanel() {
            if (this.panel) this.panel.remove();
            this.panel = null;
        }

        /** Browsers only allow music after a click, so there's always a button to begin with. */
        showCover() {
            const panel = this.openPanel('story-cover');
            if (this.options.cover) {
                const image = make('img', 'story-cover-image');
                image.alt = '';
                image.src = this.options.cover;
                panel.append(image);
            }
            const inner = make('div', 'story-panel-inner');
            if (this.options.title) inner.append(make('h2', null, this.options.title));
            const button = make('button', 'btn btn-primary btn-lg', this.options.startLabel);
            button.addEventListener('click', () => this.play());
            inner.append(button);
            panel.append(inner);
        }

        showWaiting() {
            const inner = make('div', 'story-panel-inner');
            inner.append(make('h2', null, 'To be continued'), make('p', null, 'You\'ve reached the end of what\'s out so far. Your place is saved, and you\'ll carry on from here when the next part is released.'), this.exitLink());
            this.openPanel('story-waiting').append(inner);
        }

        /** The story is waiting for a piece of art: pick one to send, or see how it's going. */
        showArt(art) {
            const inner = make('div', 'story-panel-inner');
            inner.append(make('small', null, 'Your turn to draw'), make('h2', null, art.is_pending ? 'Waiting for approval' : 'This part needs your art'), make('p', 'story-ending-text', art.prompt));
            const buttons = make('div', 'story-panel-buttons');
            const button = (className, text, click) => {
                const made = make('button', className, text);
                made.addEventListener('click', click);
                buttons.append(made);
            };

            if (art.is_pending) {
                inner.append(make('p', null, 'You sent "' + (art.piece || 'a piece') + '". The story carries on once staff approve it, and you\'ll get a notification. You can keep playing everything else.'));
                button('btn btn-secondary', 'Send a Different Piece', async () => this.show(await this.request(this.options.artUrl + '/cancel', {})));
            } else {
                if (art.rejected) inner.append(make('p', 'story-ending-text', 'Staff asked for a change to "' + (art.piece || 'your piece') + '": ' + art.rejected));
                if (art.pieces.length) {
                    const select = make('select', 'form-control');
                    select.setAttribute('aria-label', 'Your gallery pieces');
                    art.pieces.forEach(piece => {
                        const option = make('option', null, piece.title);
                        option.value = piece.id;
                        select.append(option);
                    });
                    inner.append(select);
                    button('btn btn-primary', 'Send for Approval', async () => this.show(await this.request(this.options.artUrl, { piece: select.value })));
                } else {
                    inner.append(make('p', null, 'Post it to a gallery first, then come back here to send it.'));
                }
                const gallery = make('a', 'btn btn-secondary', 'Open the Gallery');
                gallery.href = this.options.galleryUrl;
                buttons.append(gallery);
            }
            buttons.append(this.exitLink());
            inner.append(buttons);
            this.openPanel('story-waiting').append(inner);
        }

        showEnding(ending) {
            const panel = this.openPanel('story-ending');
            const inner = make('div', 'story-panel-inner');
            if (ending.image) {
                const image = make('img', 'story-ending-image');
                image.alt = '';
                image.src = ending.image;
                inner.append(image);
            }
            inner.append(make('small', null, 'Ending reached'), make('h2', null, ending.name));
            if (ending.description) inner.append(make('p', 'story-ending-text', ending.description));
            if (ending.rewards.length) {
                const label = this.options.isPreview ? 'Rewards' : (ending.is_new ? 'You received' : 'Already claimed');
                inner.append(make('p', null, label + ': ' + ending.rewards.join(', ')));
            }
            const buttons = make('div', 'story-panel-buttons');
            const again = make('button', 'btn btn-primary', 'Play Again');
            again.addEventListener('click', () => this.play());
            buttons.append(again, this.exitLink());
            inner.append(buttons);
            panel.append(inner);
        }

        exitLink() {
            const link = make('a', 'btn btn-secondary', this.options.isPreview ? 'Back to Editing' : 'Back to Storyline');
            link.href = this.options.exitUrl;
            return link;
        }

        async toggleLog() {
            if (this.panel) {
                if (this.panel.classList.contains('story-log')) {
                    this.closePanel();
                    this.logButton.focus({ preventScroll: true });
                }
                return;
            }
            if (this.ui.hidden) return;
            if (this.finishTyping) this.finishTyping();
            const steps = await this.request(this.options.logUrl);
            if (!steps || this.panel) return;

            const panel = this.openPanel('story-log');
            const header = make('div', 'story-log-header');
            const close = make('button', 'btn btn-sm btn-primary', 'Close');
            close.addEventListener('click', () => this.toggleLog());
            header.append(make('h2', null, 'Story So Far'), close);
            const list = make('div', 'story-log-list');
            list.tabIndex = 0;
            steps.forEach(step => {
                if (!step.text && !step.action) return;
                const row = make('div', 'story-log-step');
                if (step.speaker) {
                    const name = make('strong', null, step.speaker);
                    name.style.color = step.color;
                    row.append(name);
                }
                if (step.text) row.append(make('p', null, step.text));
                if (step.action) row.append(make('small', null, step.action));
                list.append(row);
            });
            panel.append(header, list);
            panel.addEventListener('keydown', e => {
                if (e.key == 'Escape') this.toggleLog();
            });
            list.scrollTop = list.scrollHeight;
            close.focus({ preventScroll: true });
        }
    }

    window.StoryPlayer = StoryPlayer;
})();
