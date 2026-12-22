<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import {
    Upload,
    ClipboardPaste,
    Star,
    Trash2,
    Link2,
    Loader2,
    ImagePlus,
    Check,
    ChevronLeft,
    ChevronRight,
    Images,
} from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const props = defineProps({
    primaryImage: { type: String, default: '' },
    gallery: { type: Array, default: () => [] },
    multiple: { type: Boolean, default: true },
    listenGlobalPaste: { type: Boolean, default: true },
});

const emit = defineEmits(['update:primaryImage', 'update:gallery']);

const { uploadImageFile, uploadImageDataUrl, notify, t } = useAdminStore();

const fileInput = ref(null);
const uploading = ref(false);
const dragging = ref(false);
const urlInput = ref('');
const showUrlBox = ref(false);
const pasteZoneFocused = ref(false);

const images = computed(() => {
    const list = [];
    if (props.primaryImage) list.push(props.primaryImage);
    for (const item of props.gallery || []) {
        const url = typeof item === 'string' ? item : (item?.local || item?.remote || '');
        if (url && !list.includes(url)) list.push(url);
    }
    return list;
});

const pushUrl = (url) => {
    if (!url) return;
    if (!props.multiple) {
        emit('update:primaryImage', url);
        emit('update:gallery', [url]);
        return;
    }
    const next = [...images.value];
    if (!next.includes(url)) {
        next.push(url);
    }
    const nextPrimary = props.primaryImage || url;
    emit('update:primaryImage', nextPrimary);
    emit('update:gallery', next);
};

const handleFiles = async (fileList) => {
    const files = Array.from(fileList || []).filter((f) => f && f.type.startsWith('image/'));
    if (!files.length) return;

    uploading.value = true;
    try {
        const targets = props.multiple ? files : [files[0]];
        for (const file of targets) {
            const url = await uploadImageFile(file);
            pushUrl(url);
        }
        notify(
            t(
                `تم رفع ${targets.length > 1 ? targets.length + ' صور' : 'الصورة'} بنجاح`,
                `Uploaded ${targets.length} image(s) successfully`
            )
        );
    } catch (err) {
        notify(err.message || t('فشل رفع الصورة', 'Image upload failed'), 'error');
    } finally {
        uploading.value = false;
    }
};

const onFileChange = (e) => {
    handleFiles(e.target.files);
    e.target.value = '';
};

const onDrop = (e) => {
    dragging.value = false;
    if (e.dataTransfer?.files?.length) {
        handleFiles(e.dataTransfer.files);
    }
};

const handlePasteEvent = async (e) => {
    const items = e.clipboardData?.items;
    if (!items) return;

    const imageFiles = [];
    for (const item of items) {
        if (item.type && item.type.startsWith('image/')) {
            const blob = item.getAsFile();
            if (blob) imageFiles.push(blob);
        }
    }

    if (imageFiles.length > 0) {
        e.preventDefault();
        await handleFiles(imageFiles);
    }
};

const pasteFromClipboardButton = async () => {
    if (typeof navigator !== 'undefined' && navigator.clipboard && navigator.clipboard.read) {
        try {
            uploading.value = true;
            const clipboardItems = await navigator.clipboard.read();
            let uploadedAny = false;
            for (const item of clipboardItems) {
                const imgType = item.types.find((type) => type.startsWith('image/'));
                if (imgType) {
                    const blob = await item.getType(imgType);
                    const ext = imgType.split('/')[1]?.replace('jpeg', 'jpg') || 'png';
                    const file = new File([blob], `clipboard-${Date.now()}.${ext}`, { type: imgType });
                    const url = await uploadImageFile(file);
                    pushUrl(url);
                    uploadedAny = true;
                    if (!props.multiple) break;
                }
            }
            if (uploadedAny) {
                notify(t('تم لصق ورفع الصورة من الحافظة!', 'Image pasted from clipboard!'));
                return;
            }
            // Fallback: check if clipboard contains an image URL or data URL as text
            if (navigator.clipboard.readText) {
                const text = (await navigator.clipboard.readText()).trim();
                if (text.startsWith('data:image/')) {
                    const url = await uploadImageDataUrl(text);
                    pushUrl(url);
                    notify(t('تم لصق الصورة بنجاح!', 'Image pasted!'));
                    return;
                }
                if (/^https?:\/\/.+/i.test(text)) {
                    pushUrl(text);
                    notify(t('تم لصق رابط الصورة!', 'Image URL pasted!'));
                    return;
                }
            }
            notify(
                t(
                    'لا توجد صورة في الحافظة حالياً. انسخ أي صورة ثم اضغط لصق أو Ctrl+V.',
                    'No image found in clipboard. Copy an image first, then click Paste or press Ctrl+V.'
                ),
                'error'
            );
        } catch {
            notify(
                t(
                    'اضغط Ctrl+V مباشرة في أي مكان بالنافذة للصق الصورة فوراً.',
                    'Press Ctrl+V (or Cmd+V) directly to paste your image.'
                )
            );
        } finally {
            uploading.value = false;
        }
    } else {
        notify(
            t(
                'اضغط Ctrl+V (أو الصق داخل مربع اللصق) لرفع الصورة من الحافظة.',
                'Press Ctrl+V (or Cmd+V) to paste an image from clipboard.'
            )
        );
    }
};

const addUrlManually = () => {
    const clean = urlInput.value.trim();
    if (!clean) return;
    pushUrl(clean);
    urlInput.value = '';
    showUrlBox.value = false;
};

const setAsPrimary = (url) => {
    const rest = images.value.filter((u) => u !== url);
    emit('update:primaryImage', url);
    emit('update:gallery', [url, ...rest]);
};

const removeImage = (url) => {
    const next = images.value.filter((u) => u !== url);
    const nextPrimary = props.primaryImage === url ? (next[0] || '') : props.primaryImage;
    emit('update:primaryImage', nextPrimary);
    emit('update:gallery', next);
};

const moveImage = (idx, delta) => {
    const next = [...images.value];
    const targetIdx = idx + delta;
    if (targetIdx < 0 || targetIdx >= next.length) return;
    [next[idx], next[targetIdx]] = [next[targetIdx], next[idx]];
    emit('update:primaryImage', next[0] || '');
    emit('update:gallery', next);
};

onMounted(() => {
    if (props.listenGlobalPaste && typeof window !== 'undefined') {
        window.addEventListener('paste', handlePasteEvent);
    }
});

onUnmounted(() => {
    if (props.listenGlobalPaste && typeof window !== 'undefined') {
        window.removeEventListener('paste', handlePasteEvent);
    }
});
</script>

<template>
    <div class="space-y-3" @paste="handlePasteEvent">
        <!-- Dropzone + Paste Controls -->
        <div
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
            tabindex="0"
            @focus="pasteZoneFocused = true"
            @blur="pasteZoneFocused = false"
            class="rounded-2xl border-2 border-dashed p-4 transition-all text-center outline-none"
            :class="[
                dragging
                    ? 'border-[#FE831C] bg-[#FE831C]/10 scale-[1.01]'
                    : pasteZoneFocused
                        ? 'border-[#1C61E7] bg-[#E1EBFF]/30'
                        : 'border-slate-300 bg-[#F8F9FB] hover:border-[#FE831C]/60',
            ]"
        >
            <input
                ref="fileInput"
                type="file"
                accept="image/*"
                :multiple="multiple"
                class="hidden"
                @change="onFileChange"
            />

            <div v-if="uploading" class="py-4 flex flex-col items-center gap-2">
                <Loader2 class="w-7 h-7 text-[#FE831C] animate-spin" />
                <div class="text-xs font-bold text-[#0D0F13]">
                    {{ t('جاري رفع الصورة...', 'Uploading image...') }}
                </div>
            </div>

            <div v-else class="space-y-3">
                <div class="flex flex-col items-center gap-1">
                    <div class="w-10 h-10 rounded-xl bg-white shadow-xs border border-slate-200 flex items-center justify-center text-[#FE831C]">
                        <ImagePlus class="w-5 h-5" />
                    </div>
                    <div class="text-xs font-extrabold text-[#0D0F13]">
                        {{ t('ارفع صورة أو الصقها مباشرة بـ Ctrl+V', 'Upload, Drop, or Paste (Ctrl+V) Image') }}
                    </div>
                    <div class="text-[11px] text-[#5C6370]">
                        {{ t('PNG, JPG, WEBP حتى 8MB — يدعم النسخ واللصق الفوري من أي مكان', 'PNG, JPG, WEBP up to 8MB — instant screenshot & clipboard paste') }}
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <button
                        type="button"
                        @click="fileInput?.click()"
                        class="h-9 px-3.5 rounded-xl bg-[#0D0F13] hover:bg-[#1E222B] text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer transition-colors"
                    >
                        <Upload class="w-3.5 h-3.5 text-[#FE831C]" />
                        <span>{{ t('رفع من الجهاز', 'Upload File') }}</span>
                    </button>

                    <button
                        type="button"
                        @click="pasteFromClipboardButton"
                        class="h-9 px-3.5 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] text-xs font-extrabold flex items-center gap-1.5 cursor-pointer transition-colors"
                    >
                        <ClipboardPaste class="w-3.5 h-3.5" />
                        <span>{{ t('لصق صورة (Paste)', 'Paste Image') }}</span>
                    </button>

                    <button
                        type="button"
                        @click="showUrlBox = !showUrlBox"
                        class="h-9 px-3 rounded-xl bg-white border border-slate-200 hover:border-slate-400 text-[#0D0F13] text-xs font-bold flex items-center gap-1.5 cursor-pointer"
                    >
                        <Link2 class="w-3.5 h-3.5 text-[#1C61E7]" />
                        <span>{{ t('رابط URL', 'Image URL') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Optional URL Input -->
        <div v-if="showUrlBox" class="flex gap-2">
            <input
                v-model="urlInput"
                type="url"
                :placeholder="t('الصق رابط الصورة https://...', 'Paste image URL https://...')"
                class="flex-1 h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs focus:outline-none focus:border-[#FE831C]"
                @keydown.enter.prevent="addUrlManually"
            />
            <button
                type="button"
                @click="addUrlManually"
                class="h-9 px-3.5 rounded-xl bg-[#1C61E7] text-white text-xs font-bold flex items-center gap-1 cursor-pointer"
            >
                <Check class="w-3.5 h-3.5" />
                <span>{{ t('إضافة', 'Add') }}</span>
            </button>
        </div>

        <!-- Gallery Thumbnails Preview & Reorder -->
        <div v-if="images.length" class="space-y-2.5 pt-1">
            <div class="flex items-center justify-between text-[11px]">
                <span class="font-extrabold text-[#0D0F13] flex items-center gap-1.5">
                    <Images class="w-3.5 h-3.5 text-[#FE831C]" />
                    <span>{{ multiple ? t(`معرض صور المنتج (${images.length} صورة)`, `Product Gallery (${images.length} photos)`) : t('الصورة المختارة', 'Selected Image') }}</span>
                </span>
                <button
                    v-if="multiple"
                    type="button"
                    @click="fileInput?.click()"
                    class="font-extrabold text-[#1C61E7] hover:underline cursor-pointer"
                >
                    + {{ t('إضافة صور أخرى للمعرض', 'Add More to Gallery') }}
                </button>
            </div>

            <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                <div
                    v-for="(img, idx) in images"
                    :key="img"
                    class="relative group rounded-xl border-2 bg-white p-1.5 aspect-square flex items-center justify-center overflow-hidden transition-all"
                    :class="img === primaryImage ? 'border-[#FE831C] shadow-sm' : 'border-slate-200'"
                >
                    <img :src="img" alt="Preview" class="w-full h-full object-contain rounded-lg" />

                    <span
                        v-if="img === primaryImage"
                        class="absolute top-1 start-1 px-1.5 py-0.5 rounded-md bg-[#FE831C] text-[#0D0F13] text-[9px] font-extrabold shadow-xs"
                    >
                        {{ t('رئيسية', 'Main') }}
                    </span>
                    <span
                        v-else
                        class="absolute top-1 start-1 px-1.5 py-0.5 rounded-md bg-black/60 text-white text-[9px] font-bold tabular-nums"
                    >
                        #{{ idx + 1 }}
                    </span>

                    <div class="absolute inset-x-1 bottom-1 flex items-center justify-between gap-1 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                        <div v-if="multiple" class="flex items-center gap-0.5">
                            <button
                                v-if="idx > 0"
                                type="button"
                                @click="moveImage(idx, -1)"
                                class="h-6 w-6 rounded-md bg-[#0D0F13]/85 text-white flex items-center justify-center cursor-pointer"
                                :title="t('تحريك للخلف', 'Move Earlier')"
                            >
                                <ChevronLeft class="w-3.5 h-3.5 rtl:rotate-180" />
                            </button>
                            <button
                                v-if="idx < images.length - 1"
                                type="button"
                                @click="moveImage(idx, 1)"
                                class="h-6 w-6 rounded-md bg-[#0D0F13]/85 text-white flex items-center justify-center cursor-pointer"
                                :title="t('تحريك للأمام', 'Move Later')"
                            >
                                <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                            </button>
                            <button
                                v-if="img !== primaryImage"
                                type="button"
                                @click="setAsPrimary(img)"
                                class="h-6 w-6 rounded-md bg-[#FE831C] text-[#0D0F13] flex items-center justify-center cursor-pointer"
                                :title="t('تعيين كصورة رئيسية', 'Set as Main Cover')"
                            >
                                <Star class="w-3 h-3 fill-current" />
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="removeImage(img)"
                            class="h-6 w-6 ms-auto rounded-md bg-rose-600/95 text-white flex items-center justify-center cursor-pointer"
                            :title="t('حذف الصورة', 'Remove image')"
                        >
                            <Trash2 class="w-3 h-3" />
                        </button>
                    </div>
                </div>

                <!-- Quick "+" Tile inside Gallery Grid -->
                <button
                    v-if="multiple"
                    type="button"
                    @click="fileInput?.click()"
                    class="rounded-xl border-2 border-dashed border-slate-300 hover:border-[#FE831C] bg-[#F8F9FB] aspect-square flex flex-col items-center justify-center gap-1 text-slate-400 hover:text-[#FE831C] cursor-pointer transition-colors"
                >
                    <ImagePlus class="w-5 h-5" />
                    <span class="text-[10px] font-bold">{{ t('أضف صورة', 'Add Photo') }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
