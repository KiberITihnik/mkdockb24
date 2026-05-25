<?php
\Bitrix\Main\UI\Extension::load("ui.vue3");
$APPLICATION->ShowHead();
define('VUE_JS_DEBUG', true);
?>
<link rel="stylesheet" href="<?= $templateFolder ?>/styles.css" >

<div id="slider">
    <div
        v-for="(slide, index) in slides"
        :key="index"
        :data-duration="slide.GROUP_DURATION"
        :class="{
            'slide': true,
            'slide-movie': slide.GROUP_ELEMENTS.VALUE === 'video',
            'slide-image': slide.GROUP_ELEMENTS.VALUE === 'image',
            'slide-double': slide.GROUP_SIZE === 2,
            'slide-single': slide.GROUP_SIZE === 1,
        }"
        v-show="index === currentSlide"
    >
        <template v-if="slide.GROUP_ELEMENTS.VALUE === 'video'">
            <video :ref="`videoPlayer-${index}`" muted>
            <source :src="slide.GROUP_ELEMENTS.SRC" type="video/mp4">
            </video>
        </template>
        <template v-else-if="slide.GROUP_ELEMENTS.VALUE === 'image'">
            <img :src="slide.GROUP_ELEMENTS.SRC" style="height:256px;object-fit:contain;" alt="изображение...">
        </template>
        <template v-else-if="slide.GROUP_SIZE === 2">
            <div class="info-block-caption slide-double-text1">{{ slide.GROUP_ELEMENTS[0].TEXT }}</div>
            <div class="info-block-caption slide-double-value1">{{ slide.GROUP_ELEMENTS[0].VALUE }}</div>
            <div class="info-block-caption slide-double-text2">{{ slide.GROUP_ELEMENTS[1].TEXT }}</div>
            <div class="info-block-caption slide-double-value2">{{ slide.GROUP_ELEMENTS[1].VALUE }}</div>
        </template>
        <template v-else-if="slide.GROUP_SIZE === 1">
            <div class="info-block-caption slide-single-text">{{ slide.GROUP_ELEMENTS[0].TEXT }}</div>
            <div class="info-block-caption slide-single-value">{{ slide.GROUP_ELEMENTS[0].VALUE }}</div>
        </template>
    </div>
</div>

<script type="text/javascript">
    BX.Vue3.BitrixVue.createApp({
        data() {
            return {
                slides: <?php echo json_encode(array_values($arResult)); ?>,
                currentSlide: 0,
                timer: null,
                videoPlayers: [],
            };
        },
        created() {
            this.startAutoSlide();
        },
        methods: {
            startAutoSlide() {
                this.timer = setInterval(() => {
                    this.nextSlide();
                }, this.slides[this.currentSlide].GROUP_DURATION * 1000);
            },
            stopAutoSlide() {
                clearInterval(this.timer);
            },
            nextSlide() {
                this.stopAutoSlide();
                const totalSlides = this.slides.length;
                this.currentSlide = (this.currentSlide + 1) % totalSlides;
                this.startAutoSlide();
                if (this.slides[this.currentSlide].GROUP_ELEMENTS.VALUE === 'video') {
                    const videoElement = this.$refs[`videoPlayer-${this.currentSlide}`][0];
                    videoElement.play();
                }
            },
        },
    }).mount('#slider');
</script>