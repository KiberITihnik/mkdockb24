<?php
// Массив слайдов
$slides = [
    [
        'name' => 'перебивка_1',
        'duration' => 5,
        'image' => 'image 3.png',
    ],
    [
        'name' => 'info_block',
        'duration' => 32,
        'captions' => file('text.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
    ],
    [
        'name' => 'перебивка_1',
        'duration' => 5,
        'image' => 'image 3.png',
    ],
    [
        'name' => 'online_channels',
        'duration' => 30,
        'text' => 'Связаться с нами просто! Задайте свой вопрос онлайн через Viber, Вконтакте и Telegram чат, или интернет-приемную на сайте uralsbyt.ru',
    ],
    [
        'name' => 'pre-entry',
        'duration' => 20,
        'text' => 'Планируйте посещение офисов заранее. Запишитесь на консультацию или закажите обратный звонок на сайте uralsbyt.ru',
    ],
    /*[
        'name' => 'pattern',
        'duration' => 5,
    ],*/
    [
        'name' => 'transm_testimony',
        'duration' => 20,
        'text' => 'Передавать показания можно онлайн в Viber, Вконтакте и Telegram или на сайте uralsbyt.ru',
    ],
    [
        'name' => 'info_indications',
        'duration' => 20,
        'text' => 'Не забывайте: передавать показания необходимо до 25 числа, производить оплату до 10 числа.',
    ],
    /*[
        'name' => 'pattern',
        'duration' => 5,
    ],*/
    [
        'name' => 'info_LK_MP',
        'duration' => 30,
        'text' => 'Регистрируйтесь в личном кабинете Уралэнергосбыт или скачивайте мобильное приложение. Это позволит контролировать счета и оплаты, передавать показания и оплатить без комиссии.',
    ],
];
?>


<!DOCTYPE html>
<html>
<head>
    <title>Слайдер</title>
    <style>
        #slider {
            width: 2176px;
            height: 256px;
            overflow: hidden;
        }

        .slide {
            width: 100%;
            height: 100%;
            display: none;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            background-color: #F2F2F2;
        }

        .slide div {
            font-size: 64px;
            color: #818181;
            padding: 0 40px; /* Отступы текста с двух сторон по 40 пикселей */
        }

        .info-block-caption {
            position: relative;
            animation: moveCaption 2s infinite;
			animation-direction: alternate;
			animation-timing-function: ease-in;
        }

        .slide .image-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
        }

        .slide .image-container img {
            max-width: 100%;
            max-height: 100%;
        }

        @keyframes moveCaption {
            0% {
                transform: translateY(0);
            }
            25% {
                transform: translateY(-25%);
            }
            50% {
                transform: translateY(-50%);
            }
            75% {
                transform: translateY(-75%);
            }
            100% {
                transform: translateY(-100%);
            }
			
        }
    </style>
    <script>

        // Ожидание загрузки DOM-дерева
        document.addEventListener('DOMContentLoaded', function() {
            // Получение слайдера и слайдов
            var slider = document.getElementById('slider');
            var slides = slider.getElementsByClassName('slide');

            // Переключение слайдов
            var currentSlideIndex = 0;

            function switchSlide() {
                slides[currentSlideIndex].style.display = 'none';
                currentSlideIndex = (currentSlideIndex + 1) % slides.length;
                slides[currentSlideIndex].style.display = 'flex';
                var duration = parseInt(slides[currentSlideIndex].dataset.duration) * 1000;
                setTimeout(switchSlide, duration);
            }

            // Запуск автоматического переключения слайдов
            var initialDuration = parseInt(slides[currentSlideIndex].dataset.duration) * 1000;
            setTimeout(switchSlide, initialDuration);

            // Обновление надписей на слайде "info_block"
            function updateInfoBlockCaption() {
                var infoBlockSlide = slides[1];
                var captions = <?php echo json_encode($slides[1]['captions']); ?>;
                var captionIndex = 0;
                var captionElement = infoBlockSlide.querySelector('.info-block-caption');

                function changeCaption() {
                    captionElement.textContent = captions[captionIndex];
                    captionIndex = (captionIndex + 1) % captions.length;
                    setTimeout(changeCaption, 2000);
                }

                changeCaption();
            }
			

            updateInfoBlockCaption();
			
        });
    </script>
</head>
<body>
    <div id="slider">
        <?php foreach ($slides as $slide): ?>
            <div class="slide" data-duration="<?php echo $slide['duration']; ?>">
                <?php if ($slide['name'] === 'перебивка_1'): ?>
                    <div class="image-container">
                        <img src="<?php echo $slide['image']; ?>" alt="Изображение">
                    </div>
                <?php elseif ($slide['name'] === 'info_block'): ?>
                    <div class="info-block-caption"></div>
                <?php elseif ($slide['name'] === 'online_channels' || $slide['name'] === 'pre-entry' || $slide['name'] === 'transm_testimony' || $slide['name'] === 'info_indications' || $slide['name'] === 'info_LK_MP'): ?>
                    <div style="font-size: 64px; text-align: center; color: #818181;"><?php echo $slide['text']; ?></div>
                <?php else: ?>
                    <div style="font-size: 64px; color: #818181;"><?php echo $slide['name']; ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>


