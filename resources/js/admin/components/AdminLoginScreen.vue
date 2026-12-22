<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Lock, Globe, ShieldCheck, Loader2, Eye, EyeOff } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, storeState, t, login, toggleLang } = useAdminStore();

const email = ref('');
const password = ref('');
const showPass = ref(false);

const submit = async () => {
    if (!email.value.trim() || !password.value) return;
    await login(email.value.trim(), password.value);
};
</script>

<template>
    <div class="min-h-screen hero-mesh flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-6 sm:p-8 space-y-6 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#0D0F13] text-white text-[10px] font-extrabold tracking-wide">
                    <ShieldCheck class="w-3.5 h-3.5 text-[#FE831C]" />
                    <span>RBAC SECURED</span>
                </span>
                <button
                    type="button"
                    @click="toggleLang"
                    class="h-8 px-3 rounded-full bg-[#F3F5F8] hover:bg-[#E1EBFF] text-[#1C61E7] text-xs font-extrabold flex items-center gap-1.5 cursor-pointer transition-colors"
                >
                    <Globe class="w-3.5 h-3.5" />
                    <span>{{ storeState.lang === 'en' ? 'عربي' : 'EN' }}</span>
                </button>
            </div>

            <div class="text-center space-y-2">
                <img :src="storeState.store.logo" alt="Nutrition Shop" class="h-16 mx-auto object-contain" />
                <h1 class="font-display font-extrabold text-3xl text-[#0D0F13] uppercase">
                    {{ t('لوحة تحكم الإدارة', 'Admin Portal') }}
                </h1>
                <p class="text-xs text-[#5C6370]">
                    {{ t('سجّل الدخول بحسابك الإداري حسب صلاحياتك', 'Sign in with your staff account and role permissions') }}
                </p>
            </div>

            <div v-if="adminState.authError" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-600">
                {{ adminState.authError }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        {{ t('البريد الإلكتروني', 'Admin Email') }}
                    </label>
                    <input
                        v-model="email"
                        required
                        type="email"
                        autocomplete="username"
                        :placeholder="t('name@domain.com', 'name@domain.com')"
                        class="w-full h-12 px-4 rounded-xl border border-slate-200 bg-[#F8F9FB] focus:bg-white text-sm focus:outline-none focus:border-[#FE831C] transition-colors"
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        {{ t('كلمة المرور', 'Password') }}
                    </label>
                    <div class="relative">
                        <input
                            v-model="password"
                            required
                            :type="showPass ? 'text' : 'password'"
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full h-12 ps-4 pe-11 rounded-xl border border-slate-200 bg-[#F8F9FB] focus:bg-white text-sm focus:outline-none focus:border-[#FE831C] transition-colors"
                        />
                        <button
                            type="button"
                            @click="showPass = !showPass"
                            class="absolute end-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer"
                            tabindex="-1"
                        >
                            <EyeOff v-if="showPass" class="w-4 h-4" />
                            <Eye v-else class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="adminState.authLoading"
                    class="w-full h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] disabled:opacity-60 text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 cursor-pointer transition-colors shadow-lg shadow-[#FE831C]/25"
                >
                    <Loader2 v-if="adminState.authLoading" class="w-4 h-4 animate-spin" />
                    <Lock v-else class="w-4 h-4" />
                    <span>{{ t('دخول للوحة التحكم', 'Sign In to Command Center') }}</span>
                </button>
            </form>

            <div class="text-center pt-2 border-t border-slate-100">
                <RouterLink to="/" class="text-xs font-bold text-[#1C61E7] hover:underline">
                    {{ t('← العودة للمتجر الرئيسي', '← Return to Public Storefront') }}
                </RouterLink>
            </div>
        </div>
    </div>
</template>
