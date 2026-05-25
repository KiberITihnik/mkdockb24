<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

?>
<script>
    // Ожидание загрузки DOM-дерева
    document.addEventListener('DOMContentLoaded', function () {
        // Получение слайдера и слайдов
        const slider = document.getElementById('slider');
        const slides = slider.getElementsByClassName('slide');
        let duration;
        // Переключение слайдов
        let prevSlideIndex    = 0;
        let currentSlideIndex = 0;
        // Запуск автоматического переключения слайдов
        let video;
            switchSlide();
        function switchSlide() {
            if (currentSlideIndex === 0) {
                prevSlideIndex = slides.length - 1;
            } else {
                prevSlideIndex = currentSlideIndex - 1;
            }
            if (currentSlideIndex === slides.length) {
                location.reload();
            }
            video = slides[currentSlideIndex].querySelector('video');
            if (video) {
                // Video playback on click
                video.addEventListener('click', function() {
                    video.play();
                });
                // Try to autoplay
                video.setAttribute("autoplay", "autoplay");
                video.play().then(function() {
                    setTimeout(showSlide, 110);
                }).catch(function(error) {
                    // Handle Error (For instance, User didn't interact with document first.)
                    console.log(error);
                    showSlide(); // Or handle in different way.
                });
            } else {
                showSlide();
            }
            function showSlide() {
                slides[prevSlideIndex].style.display = 'none';
                slides[currentSlideIndex].style.display = 'flex';
                duration = parseInt(slides[currentSlideIndex].dataset.duration) * 1000;
                currentSlideIndex = (currentSlideIndex + 1);
                setTimeout(switchSlide, duration);
            }
        }
    });
</script>
<style>
    body {
        background-color: #5e6675;
    }

    #slider {
        width: 2176px;
        height: 256px;
        overflow: hidden;
    }

    .slide {
        width: 100%;
        height: 100%;
        display: none;

        font-family: Calibri, sans-serif;
        font-weight: bold;

        justify-content: start;
        align-items: center;
        text-align: center;
        background-color: #F2F2F2;
    }

    .info-block-caption {
        position: relative;
        animation: moveCaption 2.5s forwards;
        animation-direction: alternate;
        animation-timing-function: ease-in;
    }

    .slide-movie video {
        min-width: 100%;
        min-height: 100%;
    }
    .slide-movie video::-webkit-media-controls {
        display: none !important;
    }
    .slide-image {
        /*TODO*/
    }
    .slide-double {
        background-image: url("<?= $templateFolder ?>/images/double.jpg");
        background-size: cover;
    }
    .slide-single {
        background-image: url("<?= $templateFolder ?>/images/rigth.jpg");
        background-size: cover;
    }

    .slide-single-text {
        width: 80%;
        overflow: hidden;
        font-size: 70px;
        color: #32946f;
        /*background-color: #2f83e2;*/
    }
    .slide-single-value {
        width: 20%;
        font-size: 80px;
        color: white;
        /*background-color: aqua;*/
    }

    .slide-double-text1,
    .slide-double-text2 {
        width: 30%;
        max-width: 30%;
        overflow: hidden;
        font-size: 70px;
        line-height: 85%;
        color: #32946f;
        /*background-color: #2f83e2;*/
        padding: 0 40px;
    }

    .slide-double-value1,
    .slide-double-value2 {
        width: 20%;
        max-width: 20%;
        font-size: 70px;
        color: white;
        /*background-color: aqua;*/
    }

    @keyframes moveCaption {
        0% {
            opacity: 0;
        }
        100% {
            opacity: 1;
        }
    }
</style>
<div id="slider" class="slide-single">
    <?php foreach ($arResult as $slide): ?>
        <?php if ($slide['GROUP_ELEMENTS']['VALUE'] === 'video'): ?>
                <div class="slide slide-movie" data-duration="<?= $slide['GROUP_DURATION'] ?>">
                    <video muted controls poster="<?= $templateFolder ?>/frontend.jpg">
                        <source src="<?= $slide['GROUP_ELEMENTS']['SRC'] ?>" type="video/mp4" />
                    </video>
                </div>
        <?php elseif ($slide['GROUP_ELEMENTS']['VALUE'] === 'image'): ?>
                <div class="slide slide-image" data-duration="<?= $slide['GROUP_DURATION'] ?>">
                    <img src="<?= $slide['GROUP_ELEMENTS']['SRC'] ?>"
                         style="width: 100%; height: 100%;"
                         alt="изображение...">
                </div>
        <?php elseif ($slide['GROUP_SIZE'] == 2): ?>
                <div class="slide slide-double" data-duration="<?= $slide['GROUP_DURATION'] ?>">
                    <div class="info-block-caption slide-double-text1"><?= $slide['GROUP_ELEMENTS'][0]['TEXT'] ?></div>
                    <div class="info-block-caption slide-double-value1"><?= $slide['GROUP_ELEMENTS'][0]['VALUE'] ?></div>
                    <div class="info-block-caption slide-double-text2"><?= $slide['GROUP_ELEMENTS'][1]['TEXT'] ?></div>
                    <div class="info-block-caption slide-double-value2"><?= $slide['GROUP_ELEMENTS'][1]['VALUE'] ?></div>
                </div>
        <?php elseif ($slide['GROUP_SIZE'] == 1): ?>
                <div class="slide slide-single" data-duration="<?= $slide['GROUP_DURATION'] ?>">
                    <div class="info-block-caption slide-single-text"><?= $slide['GROUP_ELEMENTS'][0]['TEXT'] ?></div>
                    <div class="info-block-caption slide-single-value"><?= $slide['GROUP_ELEMENTS'][0]['VALUE'] ?></div>
                </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>