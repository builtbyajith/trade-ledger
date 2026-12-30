<div x-data="aiAssistantWidget()"
     x-init="init()"
     @pointermove.window="onPointerMove($event)"
     @pointerup.window="onPointerUp($event)"
     @pointercancel.window="onPointerUp($event)"
     @keydown.escape.window="isOpen = false"
     x-cloak
     class="print:hidden">

    <!-- Draggable Floating AI Launcher Button -->
    <button type="button"
            x-ref="launcher"
            :style="`left: ${pos.x}px; top: ${pos.y}px;`"
            @pointerdown="startLauncherDrag($event)"
            title="Drag anywhere · Click to open HardLedger AI Copilot"
            class="fixed z-40 inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-gradient-to-r from-slate-900 via-indigo-900 to-indigo-700 text-white shadow-xl shadow-indigo-950/35 border border-indigo-400/40 select-none touch-none cursor-grab active:cursor-grabbing hover:brightness-110 transition-[filter]">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-300 shrink-0 pointer-events-none" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 2l1.9 5.8a2 2 0 0 0 1.3 1.3L21 11l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 20l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 11l5.8-1.9a2 2 0 0 0 1.3-1.3L12 2z"/>
        </svg>
        <span class="text-xs sm:text-sm font-bold tracking-tight whitespace-nowrap pointer-events-none">Ask AI</span>
    </button>

    <!-- Draggable Chat Popover -->
    <div x-show="isOpen"
         x-ref="popover"
         x-transition.opacity.duration.150ms
         :style="`left: ${popoverPos.x}px; top: ${popoverPos.y}px;`"
         class="fixed z-50 w-80 sm:w-96 h-[460px] max-w-[calc(100vw-32px)] max-h-[calc(100vh-32px)] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">

        <!-- Draggable Header -->
        <div @pointerdown="startHeaderDrag($event)"
             class="px-4 py-3 bg-gradient-to-r from-slate-900 to-indigo-900 text-white flex items-center justify-between gap-2 shrink-0 select-none touch-none cursor-grab active:cursor-grabbing">
            <div class="flex items-center gap-2 min-w-0 pointer-events-none">
                <div class="w-7 h-7 rounded-lg bg-indigo-500/30 border border-indigo-300/30 flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-300" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2l1.9 5.8a2 2 0 0 0 1.3 1.3L21 11l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 20l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 11l5.8-1.9a2 2 0 0 0 1.3-1.3L12 2z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-sm font-bold truncate">HardLedger AI Copilot</span>
                        <span class="px-1.5 py-0.5 rounded bg-amber-400 text-slate-950 text-[9px] font-extrabold uppercase shrink-0">Preview UI</span>
                    </div>
                    <div class="text-[10px] text-indigo-200">Drag header or "Ask AI" pill anywhere</div>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button"
                        @pointerdown.stop
                        @click.stop="clearChat()"
                        title="Clear chat"
                        class="px-2 py-1 rounded text-[11px] text-indigo-200 hover:bg-white/10 hover:text-white transition cursor-pointer">
                    Clear
                </button>
                <button type="button"
                        @pointerdown.stop
                        @click.stop="isOpen = false"
                        title="Close"
                        aria-label="Close AI assistant"
                        class="w-7 h-7 rounded-lg text-indigo-200 hover:bg-white/15 hover:text-white flex items-center justify-center text-lg leading-none cursor-pointer">
                    &times;
                </button>
            </div>
        </div>

        <!-- Quick Prompt Chips -->
        <div class="px-3 py-2 bg-slate-50 border-b border-slate-200 flex flex-wrap gap-1.5 shrink-0">
            <template x-for="chip in quickPrompts" :key="chip">
                <button type="button" @click="sendPrompt(chip)"
                        :disabled="typing"
                        class="px-2.5 py-1 rounded-full border border-indigo-200 bg-white text-indigo-700 text-[11px] font-medium hover:bg-indigo-50 disabled:opacity-50 transition cursor-pointer">
                    <span x-text="chip"></span>
                </button>
            </template>
        </div>

        <!-- Scrollable Message Thread -->
        <div x-ref="thread" class="flex-1 overflow-y-auto p-3 space-y-3 bg-slate-50/40">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div class="flex flex-col" :class="msg.role === 'user' ? 'items-end' : 'items-start'">
                    <div class="max-w-[85%] rounded-2xl px-3.5 py-2 text-xs leading-relaxed shadow-sm"
                         :class="msg.role === 'user'
                            ? 'bg-indigo-600 text-white rounded-br-sm'
                            : 'bg-white border border-slate-200 text-slate-800 rounded-bl-sm'">
                        <div class="whitespace-pre-line" x-text="msg.content"></div>
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1 px-1" x-text="msg.time"></span>
                </div>
            </template>

            <!-- Typing Indicator -->
            <div x-show="typing" x-cloak class="flex items-start">
                <div class="bg-white border border-slate-200 rounded-2xl rounded-bl-sm px-3.5 py-2.5 shadow-sm inline-flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce" style="animation-delay: 0ms;"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce" style="animation-delay: 120ms;"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-bounce" style="animation-delay: 240ms;"></span>
                </div>
            </div>
        </div>

        <!-- Input Bar -->
        <form @submit.prevent="sendPrompt(draft)" class="p-2.5 bg-white border-t border-slate-200 flex items-center gap-2 shrink-0">
            <input type="text"
                   x-model="draft"
                   placeholder="Ask about Khata, GST, stock, E-Way..."
                   class="flex-1 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <button type="submit"
                    :disabled="typing || !draft.trim()"
                    class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 disabled:opacity-40 cursor-pointer shrink-0">
                Send
            </button>
        </form>
    </div>
</div>

<script>
function aiAssistantWidget() {
    const POS_KEY = 'trade_ledger_ai_pos_v2';
    const MARGIN = 16;

    function formatNow() {
        return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    const welcomeMessage = () => ({
        role: 'assistant',
        content: 'Hi! I am HardLedger AI Copilot (Preview UI). Tap a quick prompt above or type a question to preview how Phase 2 live database querying will answer owner insights.',
        time: formatNow(),
    });

    return {
        isOpen: false,
        typing: false,
        draft: '',

        // Drag state (unified pointer events)
        dragTarget: null, // 'launcher' | 'header' | null
        activePointerId: null,
        startX: 0,
        startY: 0,
        initialX: 0,
        initialY: 0,
        hasMoved: false,

        pos: { x: 24, y: 120 },
        popoverPos: { x: 24, y: 120 },

        quickPrompts: [
            'Who owes the most credit today?',
            "Summarize this month's GST & ITC",
            'Which PVC items are low on stock?',
            'Show pending E-Way bills',
        ],
        messages: [welcomeMessage()],

        init() {
            const defaultLauncher = () => ({
                x: Math.max(MARGIN, window.innerWidth - 130),
                y: Math.max(72, window.innerHeight - 68),
            });

            try {
                const saved = JSON.parse(localStorage.getItem(POS_KEY) || 'null');
                if (saved && typeof saved.x === 'number' && typeof saved.y === 'number') {
                    this.pos = this.clampBox(saved.x, saved.y, 112, 42);
                } else {
                    this.pos = defaultLauncher();
                }
            } catch (e) {
                this.pos = defaultLauncher();
            }

            this.anchorPopoverToLauncher();

            window.addEventListener('resize', () => {
                const lw = this.$refs.launcher?.offsetWidth || 112;
                const lh = this.$refs.launcher?.offsetHeight || 42;
                this.pos = this.clampBox(this.pos.x, this.pos.y, lw, lh);

                if (this.isOpen) {
                    const pw = this.getPopoverDims().w;
                    const ph = this.getPopoverDims().h;
                    this.popoverPos = this.clampBox(this.popoverPos.x, this.popoverPos.y, pw, ph);
                }
            });
        },

        clampBox(x, y, width, height) {
            const maxX = Math.max(MARGIN, window.innerWidth - width - MARGIN);
            const maxY = Math.max(MARGIN, window.innerHeight - height - MARGIN);
            return {
                x: Math.round(Math.min(Math.max(MARGIN, x), maxX)),
                y: Math.round(Math.min(Math.max(MARGIN, y), maxY)),
            };
        },

        getPopoverDims() {
            return {
                w: Math.min(window.innerWidth >= 640 ? 384 : 320, window.innerWidth - MARGIN * 2),
                h: Math.min(460, window.innerHeight - MARGIN * 2),
            };
        },

        anchorPopoverToLauncher() {
            const lw = this.$refs.launcher?.offsetWidth || 112;
            const lh = this.$refs.launcher?.offsetHeight || 42;
            const { w: pw, h: ph } = this.getPopoverDims();

            // Smart quadrant positioning based on button position
            const openLeft = this.pos.x + lw / 2 > window.innerWidth / 2;
            const openAbove = this.pos.y + lh / 2 > window.innerHeight / 2;

            const rawX = openLeft ? this.pos.x + lw - pw : this.pos.x;
            const rawY = openAbove ? this.pos.y - ph - 10 : this.pos.y + lh + 10;

            this.popoverPos = this.clampBox(rawX, rawY, pw, ph);
        },

        startLauncherDrag(e) {
            if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;
            this.dragTarget = 'launcher';
            this.activePointerId = e.pointerId;
            this.startX = e.clientX;
            this.startY = e.clientY;
            this.initialX = this.pos.x;
            this.initialY = this.pos.y;
            this.hasMoved = false;
            try { e.currentTarget.setPointerCapture(e.pointerId); } catch (_) {}
        },

        startHeaderDrag(e) {
            if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;
            this.dragTarget = 'header';
            this.activePointerId = e.pointerId;
            this.startX = e.clientX;
            this.startY = e.clientY;
            this.initialX = this.popoverPos.x;
            this.initialY = this.popoverPos.y;
            this.hasMoved = false;
        },

        onPointerMove(e) {
            if (!this.dragTarget || e.pointerId !== this.activePointerId) return;

            const dx = e.clientX - this.startX;
            const dy = e.clientY - this.startY;
            if (!this.hasMoved && Math.hypot(dx, dy) > 6) {
                this.hasMoved = true;
            }
            if (!this.hasMoved) return;

            if (this.dragTarget === 'launcher') {
                const lw = this.$refs.launcher?.offsetWidth || 112;
                const lh = this.$refs.launcher?.offsetHeight || 42;
                this.pos = this.clampBox(this.initialX + dx, this.initialY + dy, lw, lh);
            } else if (this.dragTarget === 'header') {
                const { w: pw, h: ph } = this.getPopoverDims();
                this.popoverPos = this.clampBox(this.initialX + dx, this.initialY + dy, pw, ph);
            }
        },

        onPointerUp(e) {
            if (!this.dragTarget || (this.activePointerId !== null && e.pointerId !== this.activePointerId)) return;

            const target = this.dragTarget;
            const moved = this.hasMoved;

            this.dragTarget = null;
            this.activePointerId = null;
            this.hasMoved = false;

            if (target === 'launcher') {
                if (moved) {
                    try {
                        localStorage.setItem(POS_KEY, JSON.stringify(this.pos));
                    } catch (_) {}
                    if (this.isOpen) {
                        this.anchorPopoverToLauncher();
                    }
                } else {
                    // Clean click (<= 6px movement) toggles popover
                    this.isOpen = !this.isOpen;
                    if (this.isOpen) {
                        this.anchorPopoverToLauncher();
                        this.scrollToBottom();
                    }
                }
            }
        },

        clearChat() {
            this.messages = [welcomeMessage()];
            this.typing = false;
        },

        scrollToBottom() {
            this.$nextTick(() => {
                if (this.$refs.thread) {
                    this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight;
                }
            });
        },

        async sendPrompt(text) {
            const q = (text || '').trim();
            if (!q || this.typing) return;

            this.messages.push({ role: 'user', content: q, time: formatNow() });
            this.draft = '';
            this.typing = true;
            this.scrollToBottom();

            // Phase 2 Hookup: replace this preview block with fetch('/ai/chat', { method: 'POST', ... })
            await new Promise(resolve => setTimeout(resolve, 650));

            const lower = q.toLowerCase();
            let reply = 'Preview Mode: Live AI database querying via ReportService & LedgerService MCP tools will connect here in Phase 2.\n\nMeanwhile, check your Executive Dashboard KPIs or GST Reports for real-time figures.';

            if (lower.includes('credit') || lower.includes('owe') || lower.includes('khata')) {
                reply = 'Preview Reply — Khata Receivable:\nIn Phase 2, I will query LedgerService & top pending tax invoices to list exact debtors, aging days, and WhatsApp reminder drafts.\n\nFor now, see "Top 5 Pending Khata Debtors" on your Dashboard and click "₹ Collect".';
            } else if (lower.includes('gst') || lower.includes('itc')) {
                reply = 'Preview Reply — Monthly GST & ITC:\nIn Phase 2, I will summarize GSTR-1 Output Tax (incl. CDNR credit notes) minus GSTR-2B Purchase ITC (net of vendor debit notes) automatically.\n\nFor live numbers, open GST Reports & Exports from the sidebar.';
            } else if (lower.includes('stock') || lower.includes('low')) {
                reply = 'Preview Reply — Low & Negative Stock:\nIn Phase 2, I will flag PVC pipes/fittings running low and suggest reorder quantities from recent sales velocity.\n\nRight now, check the "Low & Negative Stock Watchlist" table on the Dashboard.';
            } else if (lower.includes('eway') || lower.includes('e-way')) {
                reply = 'Preview Reply — Pending E-Way Bills:\nIn Phase 2, I will list invoices above ₹1,00,000 (TN) / ₹50,000 (Inter-state) missing E-Way Bill numbers and prepare NIC JSON downloads.\n\nUse the "JSON" shortcut inside the Dashboard E-Way Bills card today.';
            }

            this.messages.push({ role: 'assistant', content: reply, time: formatNow() });
            this.typing = false;
            this.scrollToBottom();
        },
    };
}
</script>
