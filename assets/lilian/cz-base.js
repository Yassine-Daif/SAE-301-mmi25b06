/* Copie du labo vol. 3 de Lilian (public/labo-fichiers/lilian/js/cz-base.js). Seules retouches : adresses des images
   (window.CZ_IMAGES), titre et phrases lus dans la page, arrêt propre quand le héros ou la mer est absent, et la couronne du héros
   confiée à assets/riviere.js (rivière de chocolat du vol. 2). */
/* Labo Huit mains · vol. 3 Chou'zy — socle : logo vivant (calques animables), humeurs,
   nappages qui ondulent entre les sections, héros (01) et mer de chocolat (20). */
window.CZ = (() => {
const { $, $$, rnd, pick, clamp, lerp, ease, fit, loop, local, burst, RM, state, anim, SPRING, OUT, wait } = H8;
const NS = 'http://www.w3.org/2000/svg';
const COL = { noir: '#432617', lait: '#5B2C19', moka: '#906F4E', burly: '#DEB887', pate: '#E5C89C', creme: '#EED7B1', blanc: '#FFFBF0', doree: '#EAA951', citron: '#FFD84D', rose: '#FC8CBE', fram: '#F35496' };
const CRUMBS = [COL.doree, COL.lait, COL.pate, COL.citron, COL.noir];
const PAT = ['eclair', 'chou', 'tartelette', 'macaron-rose', 'macaron-citron', 'macaron-choco', 'cookie', 'madeleine', 'croissant', 'cupcake', 'gateau', 'cannele', 'donut', 'tarte-citron', 'millefeuille', 'religieuse', 'brownie'];
const pat = n => (window.CZ_IMAGES || {})[n] || `assets/cz/p-${n}.svg`;

/* ============ logo : un seul téléchargement, injecté partout avec des masques uniques ============ */
let uid = 0;
const ready = Promise.resolve("<svg width=\"377\" height=\"310\" viewBox=\"0 0 377 310\" fill=\"none\" xmlns=\"http://www.w3.org/2000/svg\" xmlns:xlink=\"http://www.w3.org/1999/xlink\">\r\n<g class=\"czlogo-g\">\r\n<path class=\"apstar s1\" d=\"M350.851 140.803C351.374 139.289 353.32 138.876 354.413 140.046L358.795 144.739C359.188 145.16 359.734 145.403 360.31 145.413L366.73 145.53C368.331 145.559 369.326 147.282 368.55 148.684L365.441 154.301C365.163 154.805 365.1 155.4 365.268 155.95L367.141 162.092C367.608 163.624 366.277 165.102 364.704 164.798L358.401 163.577C357.836 163.468 357.251 163.592 356.779 163.922L351.517 167.601C350.204 168.519 348.387 167.71 348.19 166.12L347.403 159.747C347.333 159.176 347.034 158.658 346.574 158.312L341.449 154.444C340.171 153.479 340.379 151.5 341.83 150.823L347.647 148.105C348.168 147.861 348.569 147.417 348.756 146.873L350.851 140.803Z\" fill=\"#EAA951\"/>\r\n<path class=\"apstar s2\" d=\"M327.604 31.4947C329.404 29.6971 332.47 30.4616 333.216 32.8938L336.204 42.6439C336.472 43.5176 337.083 44.2455 337.897 44.6609L346.98 49.2969C349.246 50.4534 349.466 53.6057 347.383 55.0663L339.034 60.9213C338.286 61.446 337.782 62.2518 337.638 63.1543L336.036 73.2254C335.636 75.7377 332.707 76.9215 330.674 75.3919L322.525 69.2604C321.795 68.711 320.873 68.4811 319.97 68.6234L309.897 70.2117C307.384 70.6079 305.353 68.1872 306.18 65.7813L309.493 56.1368C309.79 55.2725 309.724 54.3247 309.309 53.5102L304.686 44.4207C303.533 42.1532 305.207 39.4734 307.751 39.516L317.947 39.6869C318.861 39.7022 319.742 39.3463 320.388 38.7005L327.604 31.4947Z\" fill=\"#EAA951\"/>\r\n<path class=\"apstar s3\" d=\"M72.4725 18.09C73.0523 16.1983 75.4371 15.6037 76.8372 17.0018L82.4495 22.6064C82.9525 23.1086 83.6377 23.3854 84.3484 23.3735L92.2789 23.2406C94.2572 23.2075 95.5596 25.2918 94.6626 27.0554L91.0666 34.125C90.7444 34.7585 90.6928 35.4957 90.9238 36.1679L93.5008 43.6692C94.1437 45.5404 92.5638 47.4232 90.6094 47.115L82.7746 45.8797C82.0725 45.769 81.3554 45.9478 80.7875 46.3752L74.4497 51.1441C72.8687 52.3338 70.5899 51.4131 70.279 49.459L69.0328 41.626C68.9211 40.924 68.5295 40.2973 67.9475 39.8892L61.4535 35.3353C59.8335 34.1993 60.005 31.7475 61.7673 30.848L68.8319 27.2422C69.465 26.9191 69.94 26.353 70.1483 25.6734L72.4725 18.09Z\" fill=\"#EAA951\"/>\r\n<path class=\"apstar s4\" d=\"M44.8116 124.23C46.998 121.889 50.8903 122.716 51.9354 125.745L56.1246 137.884C56.5001 138.972 57.3006 139.861 58.3433 140.348L69.978 145.783C72.8803 147.139 73.2963 151.096 70.7392 153.026L60.4889 160.761C59.5702 161.455 58.972 162.491 58.831 163.633L57.2571 176.378C56.8645 179.557 53.2293 181.176 50.6039 179.34L40.0795 171.982C39.1363 171.322 37.9661 171.073 36.8362 171.292L24.2288 173.734C21.0838 174.343 18.4212 171.386 19.3556 168.322L23.1016 156.038C23.4373 154.938 23.3123 153.748 22.755 152.741L16.5371 141.505C14.986 138.702 16.9756 135.256 20.1785 135.198L33.018 134.965C34.1687 134.944 35.2617 134.457 36.0471 133.616L44.8116 124.23Z\" fill=\"#EAA951\"/>\r\n<g class=\"ap-tent\">\r\n<path class=\"t1\" d=\"M147.375 215C146.075 215.2 142.075 215.9 139.475 216.4C136.875 216.9 134.275 217.5 131.575 217.8C128.975 218.1 126.375 218.3 123.875 218.1C121.275 217.8 118.674 217.1 116.274 216.2C113.874 215.2 111.575 213.9 109.475 212.3C107.475 210.7 105.575 208.7 104.075 206.7C102.575 204.6 101.275 202.2 100.475 199.8C99.5745 197.4 98.9745 194.7 98.7745 192.2C98.6745 189.6 98.7745 186.8 99.3745 184.4C99.9745 181.9 100.775 179.1 102.375 177.4C103.975 175.6 106.775 174.2 109.075 174.1C111.375 173.9 114.475 174.8 116.175 176.3C117.975 177.8 119.574 180.6 119.774 182.9C120.074 185.2 118.875 188.3 117.875 190.1C116.775 191.9 114.075 192.9 113.275 193.5\" stroke-width=\"22\" stroke-linecap=\"round\" stroke=\"#EAA951\"/>\r\n<path class=\"t2\" d=\"M167.374 227C166.674 228.1 164.574 231.5 163.174 233.8C161.674 236 160.274 238.3 158.874 240.6C157.474 242.8 156.074 245.1 154.674 247.4C153.174 249.6 151.974 252 150.174 253.9C148.374 255.9 146.274 257.7 143.974 258.9C141.674 260.2 139.074 261.2 136.474 261.6C133.874 262.1 131.074 262.1 128.474 261.7C125.874 261.3 123.274 260.5 120.974 259.2C118.674 258 116.074 256.4 114.574 254.4C113.174 252.4 111.974 249.4 112.274 247.1C112.574 244.9 114.374 241.9 116.274 240.7C118.274 239.4 121.674 238.9 123.874 239.6C126.074 240.3 128.474 243.2 129.474 244.7C130.574 246.2 130.074 247.9 130.274 248.6\" stroke-width=\"22\" stroke-linecap=\"round\" stroke=\"#EAA951\"/>\r\n<path class=\"t3\" d=\"M189.375 231C189.175 232.3 188.775 236.3 188.375 238.9C188.075 241.6 187.775 244.2 187.475 246.9C187.075 249.5 186.775 252.2 186.475 254.8C186.175 257.5 185.775 260.1 185.475 262.8C185.175 265.4 184.875 268.1 184.475 270.7C184.175 273.3 184.175 276.1 183.375 278.6C182.675 281 181.475 283.6 179.775 285.4C178.075 287.3 175.675 288.9 173.375 289.8C170.975 290.6 168.175 290.9 165.675 290.6C163.175 290.2 160.475 289.1 158.475 287.7C156.475 286.2 154.075 283.8 153.575 281.6C153.175 279.4 154.075 275.9 155.575 274.4C157.175 273 160.975 272.3 162.975 273.1C164.875 273.9 166.675 277.8 167.375 279.1C168.075 280.4 167.275 280.7 167.175 281.1\" stroke-width=\"22\" stroke-linecap=\"round\" stroke=\"#EAA951\"/>\r\n<path class=\"t4\" d=\"M263.375 215C264.675 215.2 268.675 215.9 271.275 216.4C273.875 216.9 276.474 217.5 279.174 217.8C281.774 218.1 284.375 218.3 286.875 218.1C289.475 217.8 292.075 217.1 294.475 216.2C296.875 215.2 299.175 213.9 301.275 212.3C303.275 210.7 305.174 208.7 306.674 206.7C308.174 204.6 309.475 202.2 310.275 199.8C311.175 197.4 311.775 194.7 311.975 192.2C312.075 189.6 311.975 186.8 311.375 184.4C310.775 181.9 309.975 179.1 308.375 177.4C306.775 175.6 303.974 174.2 301.674 174.1C299.374 173.9 296.275 174.8 294.575 176.3C292.775 177.8 291.175 180.6 290.975 182.9C290.675 185.2 291.875 188.3 292.875 190.1C293.975 191.9 296.675 192.9 297.475 193.5\" stroke-width=\"22\" stroke-linecap=\"round\" stroke=\"#EAA951\"/>\r\n<path class=\"t5\" d=\"M243.375 227C244.075 228.1 246.175 231.5 247.575 233.8C249.075 236 250.475 238.3 251.875 240.6C253.275 242.8 254.675 245.1 256.075 247.4C257.575 249.6 258.775 252 260.575 253.9C262.375 255.9 264.475 257.7 266.775 258.9C269.075 260.2 271.675 261.2 274.275 261.6C276.875 262.1 279.675 262.1 282.275 261.7C284.875 261.3 287.475 260.5 289.775 259.2C292.075 258 294.674 256.4 296.174 254.4C297.574 252.4 298.775 249.4 298.475 247.1C298.175 244.9 296.375 241.9 294.475 240.7C292.475 239.4 289.075 238.9 286.875 239.6C284.675 240.3 282.275 243.2 281.275 244.7C280.175 246.2 280.675 247.9 280.475 248.6\" stroke-width=\"22\" stroke-linecap=\"round\" stroke=\"#EAA951\"/>\r\n<path class=\"t6\" d=\"M221.375 231C221.575 232.3 221.975 236.3 222.375 238.9C222.675 241.6 222.975 244.2 223.275 246.9C223.675 249.5 223.975 252.2 224.275 254.8C224.575 257.5 224.975 260.1 225.275 262.8C225.575 265.4 225.875 268.1 226.275 270.7C226.575 273.3 226.575 276.1 227.375 278.6C228.075 281 229.275 283.6 230.975 285.4C232.675 287.3 235.075 288.9 237.375 289.8C239.775 290.6 242.575 290.9 245.075 290.6C247.575 290.2 250.275 289.1 252.275 287.7C254.275 286.2 256.674 283.8 257.174 281.6C257.574 279.4 256.674 275.9 255.174 274.4C253.574 273 249.775 272.3 247.775 273.1C245.875 273.9 244.075 277.8 243.375 279.1C242.675 280.4 243.475 280.7 243.575 281.1\" stroke-width=\"22\" stroke-linecap=\"round\" stroke=\"#EAA951\"/>\r\n</g>\r\n<path class=\"ap-toque\" d=\"M205.375 19C225.521 19 242.765 31.4124 249.884 49.0059C271.741 49.2788 289.375 67.0788 289.375 89C289.375 101.165 283.943 112.059 275.375 119.396V225C228.708 237 182.041 237 135.375 225V119.396C126.806 112.059 121.375 101.165 121.375 89C121.375 67.0791 139.008 49.2794 160.864 49.0059C167.983 31.4122 185.228 19 205.375 19Z\" fill=\"#EAA951\"/>\r\n<g class=\"tent\">\r\n<path class=\"t1\" d=\"M138.375 207C137.075 207.2 133.075 207.9 130.475 208.4C127.875 208.9 125.275 209.5 122.575 209.8C119.975 210.1 117.375 210.3 114.875 210.1C112.275 209.8 109.674 209.1 107.274 208.2C104.874 207.2 102.575 205.9 100.475 204.3C98.4745 202.7 96.5745 200.7 95.0745 198.7C93.5745 196.6 92.2745 194.2 91.4745 191.8C90.5745 189.4 89.9745 186.7 89.7745 184.2C89.6745 181.6 89.7745 178.8 90.3745 176.4C90.9745 173.9 91.7745 171.1 93.3745 169.4C94.9745 167.6 97.7745 166.2 100.075 166.1C102.375 165.9 105.475 166.8 107.175 168.3C108.975 169.8 110.574 172.6 110.774 174.9C111.074 177.2 109.875 180.3 108.875 182.1C107.775 183.9 105.075 184.9 104.275 185.5\" stroke-width=\"6\" stroke-linecap=\"round\" stroke=\"#432617\"/>\r\n<path class=\"t2\" d=\"M158.374 219C157.674 220.1 155.574 223.5 154.174 225.8C152.674 228 151.274 230.3 149.874 232.6C148.474 234.8 147.074 237.1 145.674 239.4C144.174 241.6 142.974 244 141.174 245.9C139.374 247.9 137.274 249.7 134.974 250.9C132.674 252.2 130.074 253.2 127.474 253.6C124.874 254.1 122.074 254.1 119.474 253.7C116.874 253.3 114.274 252.5 111.974 251.2C109.674 250 107.074 248.4 105.574 246.4C104.174 244.4 102.974 241.4 103.274 239.1C103.574 236.9 105.374 233.9 107.274 232.7C109.274 231.4 112.674 230.9 114.874 231.6C117.074 232.3 119.474 235.2 120.474 236.7C121.574 238.2 121.074 239.9 121.274 240.6\" stroke-width=\"6\" stroke-linecap=\"round\" stroke=\"#432617\"/>\r\n<path class=\"t3\" d=\"M180.375 223C180.175 224.3 179.775 228.3 179.375 230.9C179.075 233.6 178.775 236.2 178.475 238.9C178.075 241.5 177.775 244.2 177.475 246.8C177.175 249.5 176.775 252.1 176.475 254.8C176.175 257.4 175.875 260.1 175.475 262.7C175.175 265.3 175.175 268.1 174.375 270.6C173.675 273 172.475 275.6 170.775 277.4C169.075 279.3 166.675 280.9 164.375 281.8C161.975 282.6 159.175 282.9 156.675 282.6C154.175 282.2 151.475 281.1 149.475 279.7C147.475 278.2 145.075 275.8 144.575 273.6C144.175 271.4 145.075 267.9 146.575 266.4C148.175 265 151.975 264.3 153.975 265.1C155.875 265.9 157.675 269.8 158.375 271.1C159.075 272.4 158.275 272.7 158.175 273.1\" stroke-width=\"6\" stroke-linecap=\"round\" stroke=\"#432617\"/>\r\n<path class=\"t4\" d=\"M254.375 207C255.675 207.2 259.675 207.9 262.275 208.4C264.875 208.9 267.474 209.5 270.174 209.8C272.774 210.1 275.375 210.3 277.875 210.1C280.475 209.8 283.075 209.1 285.475 208.2C287.875 207.2 290.175 205.9 292.275 204.3C294.275 202.7 296.174 200.7 297.674 198.7C299.174 196.6 300.475 194.2 301.275 191.8C302.175 189.4 302.775 186.7 302.975 184.2C303.075 181.6 302.975 178.8 302.375 176.4C301.775 173.9 300.975 171.1 299.375 169.4C297.775 167.6 294.974 166.2 292.674 166.1C290.374 165.9 287.275 166.8 285.575 168.3C283.775 169.8 282.175 172.6 281.975 174.9C281.675 177.2 282.875 180.3 283.875 182.1C284.975 183.9 287.675 184.9 288.475 185.5\" stroke-width=\"6\" stroke-linecap=\"round\" stroke=\"#432617\"/>\r\n<path class=\"t5\" d=\"M234.375 219C235.075 220.1 237.175 223.5 238.575 225.8C240.075 228 241.475 230.3 242.875 232.6C244.275 234.8 245.675 237.1 247.075 239.4C248.575 241.6 249.775 244 251.575 245.9C253.375 247.9 255.475 249.7 257.775 250.9C260.075 252.2 262.675 253.2 265.275 253.6C267.875 254.1 270.675 254.1 273.275 253.7C275.875 253.3 278.475 252.5 280.775 251.2C283.075 250 285.674 248.4 287.174 246.4C288.574 244.4 289.775 241.4 289.475 239.1C289.175 236.9 287.375 233.9 285.475 232.7C283.475 231.4 280.075 230.9 277.875 231.6C275.675 232.3 273.275 235.2 272.275 236.7C271.175 238.2 271.675 239.9 271.475 240.6\" stroke-width=\"6\" stroke-linecap=\"round\" stroke=\"#432617\"/>\r\n<path class=\"t6\" d=\"M212.375 223C212.575 224.3 212.975 228.3 213.375 230.9C213.675 233.6 213.975 236.2 214.275 238.9C214.675 241.5 214.975 244.2 215.275 246.8C215.575 249.5 215.975 252.1 216.275 254.8C216.575 257.4 216.875 260.1 217.275 262.7C217.575 265.3 217.575 268.1 218.375 270.6C219.075 273 220.275 275.6 221.975 277.4C223.675 279.3 226.075 280.9 228.375 281.8C230.775 282.6 233.575 282.9 236.075 282.6C238.575 282.2 241.275 281.1 243.275 279.7C245.275 278.2 247.674 275.8 248.174 273.6C248.574 271.4 247.674 267.9 246.174 266.4C244.574 265 240.775 264.3 238.775 265.1C236.875 265.9 235.075 269.8 234.375 271.1C233.675 272.4 234.475 272.7 234.575 273.1\" stroke-width=\"6\" stroke-linecap=\"round\" stroke=\"#432617\"/>\r\n</g>\r\n<path class=\"toque\" d=\"M196.375 11C216.521 11 233.765 23.4124 240.884 41.0059C262.741 41.2788 280.375 59.0788 280.375 81C280.375 93.1646 274.943 104.059 266.375 111.396V217C219.708 229 173.041 229 126.375 217V111.396C117.806 104.059 112.375 93.1646 112.375 81C112.375 59.0791 130.008 41.2794 151.864 41.0059C158.983 23.4122 176.228 11 196.375 11Z\" fill=\"#FFFBF0\" stroke-width=\"6\" stroke-linejoin=\"round\" stroke=\"#432617\"/>\r\n<g class=\"visage\">\r\n<path class=\"band\" d=\"M127.375 191C173.375 203 219.375 203 265.375 191\" stroke-width=\"6\" stroke-linecap=\"round\" stroke=\"#432617\"/>\r\n<path class=\"cheek\" d=\"M140.375 168.5C147.554 168.5 153.375 165.142 153.375 161C153.375 156.858 147.554 153.5 140.375 153.5C133.195 153.5 127.375 156.858 127.375 161C127.375 165.142 133.195 168.5 140.375 168.5Z\" fill=\"#FC8CBE\" fill-opacity=\"0.75\"/>\r\n<path class=\"cheek\" d=\"M252.375 168.5C259.554 168.5 265.375 165.142 265.375 161C265.375 156.858 259.554 153.5 252.375 153.5C245.195 153.5 239.375 156.858 239.375 161C239.375 165.142 245.195 168.5 252.375 168.5Z\" fill=\"#FC8CBE\" fill-opacity=\"0.75\"/>\r\n<path class=\"eyes\" d=\"M154.375 125L172.375 135L154.375 145M238.375 125L220.375 135L238.375 145\" stroke-width=\"6\" stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke=\"#432617\"/>\r\n<path class=\"mouth\" d=\"M176.375 157C176.375 185 216.375 185 216.375 157H176.375Z\" fill=\"#432617\" stroke-width=\"4\" stroke-linejoin=\"round\" stroke=\"#432617\"/>\r\n<path class=\"tongue\" d=\"M185.375 172C189.375 168 203.375 168 207.375 172C203.375 178 189.375 178 185.375 172Z\" fill=\"#F35496\"/>\r\n</g>\r\n<g class=\"star s1\">\r\n<use xlink:href=\"#stroke0__U__\" fill=\"#FFD84D\"/>\r\n<mask id=\"stroke1__U__\" fill=\"white\">\r\n<use xlink:href=\"#stroke0__U__\"/>\r\n</mask>\r\n<path d=\"M25.018 127.965L12.1785 128.198C8.97563 128.256 6.98601 131.702 8.53711 134.505L14.755 145.741C15.3123 146.748 15.4373 147.938 15.1016 149.038L11.3556 161.322C10.4212 164.386 13.0838 167.343 16.2288 166.734L28.8362 164.292C29.9661 164.073 31.1363 164.322 32.0795 164.982L42.6039 172.34C45.2293 174.176 48.8645 172.557 49.2571 169.378L50.831 156.633C50.972 155.491 51.5702 154.455 52.4889 153.761L62.7392 146.026C65.2963 144.096 64.8803 140.139 61.978 138.783L50.3433 133.348C49.3006 132.861 48.5001 131.972 48.1246 130.884L43.9354 118.745C42.8903 115.716 38.998 114.889 36.8116 117.23L28.0471 126.616C27.2617 127.457 26.1687 127.944 25.018 127.965Z\" stroke-width=\"10\" stroke-linejoin=\"round\" stroke=\"#432617\" mask=\"url(#stroke1__U__)\"/>\r\n</g>\r\n<g class=\"star s2\">\r\n<use xlink:href=\"#stroke2__U__\" fill=\"#FFD84D\"/>\r\n<mask id=\"stroke3__U__\" fill=\"white\">\r\n<use xlink:href=\"#stroke2__U__\"/>\r\n</mask>\r\n<path d=\"M60.8319 20.2422L53.7673 23.848C52.005 24.7475 51.8335 27.1993 53.4535 28.3353L59.9475 32.8892C60.5295 33.2973 60.9211 33.924 61.0328 34.626L62.279 42.459C62.5899 44.4131 64.8687 45.3338 66.4497 44.1441L72.7875 39.3752C73.3554 38.9478 74.0725 38.769 74.7746 38.8797L82.6094 40.115C84.5638 40.4232 86.1437 38.5404 85.5008 36.6692L82.9238 29.1679C82.6928 28.4957 82.7444 27.7585 83.0666 27.125L86.6626 20.0554C87.5596 18.2918 86.2572 16.2075 84.2789 16.2406L76.3484 16.3735C75.6377 16.3854 74.9525 16.1086 74.4495 15.6064L68.8372 10.0018C67.4371 8.60368 65.0523 9.19827 64.4725 11.09L62.1483 18.6734C61.94 19.353 61.465 19.9191 60.8319 20.2422Z\" stroke-width=\"10\" stroke-linejoin=\"round\" stroke=\"#432617\" mask=\"url(#stroke3__U__)\"/>\r\n</g>\r\n<g class=\"star s3\">\r\n<use xlink:href=\"#stroke4__U__\" fill=\"#FFD84D\"/>\r\n<mask id=\"stroke5__U__\" fill=\"white\">\r\n<use xlink:href=\"#stroke4__U__\"/>\r\n</mask>\r\n<path d=\"M309.947 32.6869L299.751 32.516C297.207 32.4734 295.533 35.1532 296.686 37.4207L301.309 46.5102C301.724 47.3247 301.79 48.2725 301.493 49.1368L298.18 58.7813C297.353 61.1872 299.384 63.6079 301.897 63.2117L311.97 61.6234C312.873 61.4811 313.795 61.711 314.525 62.2604L322.674 68.3919C324.707 69.9215 327.636 68.7377 328.036 66.2254L329.638 56.1543C329.782 55.2518 330.286 54.446 331.034 53.9213L339.383 48.0663C341.466 46.6057 341.246 43.4534 338.98 42.2969L329.897 37.6609C329.083 37.2455 328.472 36.5176 328.204 35.6439L325.216 25.8938C324.47 23.4616 321.404 22.6971 319.604 24.4946L312.388 31.7005C311.742 32.3463 310.861 32.7022 309.947 32.6869Z\" stroke-width=\"10\" stroke-linejoin=\"round\" stroke=\"#432617\" mask=\"url(#stroke5__U__)\"/>\r\n</g>\r\n<g class=\"star s4\">\r\n<use xlink:href=\"#stroke6__U__\" fill=\"#FFD84D\"/>\r\n<mask id=\"stroke7__U__\" fill=\"white\">\r\n<use xlink:href=\"#stroke6__U__\"/>\r\n</mask>\r\n<path d=\"M339.647 141.105L333.83 143.823C332.379 144.5 332.171 146.479 333.449 147.444L338.574 151.312C339.034 151.658 339.333 152.176 339.403 152.747L340.19 159.12C340.387 160.71 342.204 161.519 343.517 160.601L348.779 156.922C349.251 156.592 349.836 156.468 350.401 156.577L356.704 157.798C358.277 158.102 359.608 156.624 359.141 155.092L357.268 148.95C357.1 148.4 357.163 147.805 357.441 147.301L360.55 141.684C361.326 140.282 360.331 138.559 358.73 138.53L352.31 138.413C351.734 138.403 351.188 138.16 350.795 137.739L346.413 133.046C345.32 131.876 343.374 132.289 342.851 133.803L340.756 139.873C340.569 140.417 340.168 140.861 339.647 141.105Z\" stroke-width=\"8\" stroke-linejoin=\"round\" stroke=\"#432617\" mask=\"url(#stroke7__U__)\"/>\r\n</g>\r\n</g>\r\n<defs>\r\n<path id=\"stroke0__U__\" d=\"M36.8116 117.23C38.998 114.889 42.8903 115.716 43.9354 118.745L48.1246 130.884C48.5001 131.972 49.3006 132.861 50.3433 133.348L61.978 138.783C64.8803 140.139 65.2963 144.096 62.7392 146.026L52.4889 153.761C51.5702 154.455 50.972 155.491 50.831 156.633L49.2571 169.378C48.8645 172.557 45.2293 174.176 42.6039 172.34L32.0795 164.982C31.1363 164.322 29.9661 164.073 28.8362 164.292L16.2288 166.734C13.0838 167.343 10.4212 164.386 11.3556 161.322L15.1016 149.038C15.4373 147.938 15.3123 146.748 14.755 145.741L8.53711 134.505C6.98601 131.702 8.97563 128.256 12.1785 128.198L25.018 127.965C26.1687 127.944 27.2617 127.457 28.0471 126.616L36.8116 117.23Z\"/>\r\n<path id=\"stroke2__U__\" d=\"M64.4725 11.09C65.0523 9.19827 67.4371 8.60368 68.8372 10.0018L74.4495 15.6064C74.9525 16.1086 75.6377 16.3854 76.3484 16.3735L84.2789 16.2406C86.2572 16.2075 87.5596 18.2918 86.6626 20.0554L83.0666 27.125C82.7444 27.7585 82.6928 28.4957 82.9238 29.1679L85.5008 36.6692C86.1437 38.5404 84.5638 40.4232 82.6094 40.115L74.7746 38.8797C74.0725 38.769 73.3554 38.9478 72.7875 39.3752L66.4497 44.1441C64.8687 45.3338 62.5899 44.4131 62.279 42.459L61.0328 34.626C60.9211 33.924 60.5295 33.2973 59.9475 32.8892L53.4535 28.3353C51.8335 27.1993 52.005 24.7475 53.7673 23.848L60.8319 20.2422C61.465 19.9191 61.94 19.353 62.1483 18.6734L64.4725 11.09Z\"/>\r\n<path id=\"stroke4__U__\" d=\"M319.604 24.4947C321.404 22.6971 324.47 23.4616 325.216 25.8938L328.204 35.6439C328.472 36.5176 329.083 37.2455 329.897 37.6609L338.98 42.2969C341.246 43.4534 341.466 46.6057 339.383 48.0663L331.034 53.9213C330.286 54.446 329.782 55.2518 329.638 56.1543L328.036 66.2254C327.636 68.7377 324.707 69.9215 322.674 68.3919L314.525 62.2604C313.795 61.711 312.873 61.4811 311.97 61.6234L301.897 63.2117C299.384 63.6079 297.353 61.1872 298.18 58.7813L301.493 49.1368C301.79 48.2725 301.724 47.3247 301.309 46.5102L296.686 37.4207C295.533 35.1532 297.207 32.4734 299.751 32.516L309.947 32.6869C310.861 32.7022 311.742 32.3463 312.388 31.7005L319.604 24.4947Z\"/>\r\n<path id=\"stroke6__U__\" d=\"M342.851 133.803C343.374 132.289 345.32 131.876 346.413 133.046L350.795 137.739C351.188 138.16 351.734 138.403 352.31 138.413L358.73 138.53C360.331 138.559 361.326 140.282 360.55 141.684L357.441 147.301C357.163 147.805 357.1 148.4 357.268 148.95L359.141 155.092C359.608 156.624 358.277 158.102 356.704 157.798L350.401 156.577C349.836 156.468 349.251 156.592 348.779 156.922L343.517 160.601C342.204 161.519 340.387 160.71 340.19 159.12L339.403 152.747C339.333 152.176 339.034 151.658 338.574 151.312L333.449 147.444C332.171 146.479 332.379 144.5 333.83 143.823L339.647 141.105C340.168 140.861 340.569 140.417 340.756 139.873L342.851 133.803Z\"/>\r\n</defs>\r\n</svg>\r\n").then(txt => {
  txt = txt.replace(/^[\s\S]*?<svg/, '<svg').replace(' width="377" height="310"', ' role="presentation"');
  $$('.czlogo:not([data-svg])').forEach(el => { el.insertAdjacentHTML('afterbegin', txt.replace(/__U__/g, '_cz' + (++uid))); });
  // Une autre mascotte aux mêmes calques (le poulpe parent) : son SVG est lu à l'adresse donnée par data-svg.
  $$('.czlogo[data-svg]').forEach(el => fetch(el.dataset.svg).then(r => r.text()).then(t => el.insertAdjacentHTML('afterbegin', t.replace(/^[\s\S]*?<svg/, '<svg').replace(' width="377" height="310"', ' role="presentation"'))));
  return txt;
}).catch(() => { $$('.czlogo').forEach(el => { el.innerHTML = `<img src="${(window.CZ_IMAGES || {}).logo}" alt="" style="width:100%">`; }); });

/* ============ humeurs : yeux, bouche et langue redessinés dans le repère du logo ============ */
const MOODS = {
  ravi: { eyes: ['M154.375 125L172.375 135L154.375 145M238.375 125L220.375 135L238.375 145', 'none'], mouth: ['M176.375 157C176.375 185 216.375 185 216.375 157H176.375Z', COL.noir], tongue: ['M185.375 172C189.375 168 203.375 168 207.375 172C203.375 178 189.375 178 185.375 172Z', 1], cheek: 1 },
  curieux: { eyes: ['M156 135a7.5 9 0 1 0 15 0a7.5 9 0 1 0 -15 0ZM221 135a7.5 9 0 1 0 15 0a7.5 9 0 1 0 -15 0Z', COL.noir], mouth: ['M187 167a9.5 10 0 1 0 19 0a9.5 10 0 1 0 -19 0Z', COL.noir], tongue: ['M190 172C193 170 200 170 203 172C200 176 193 176 190 172Z', 0], cheek: .8 },
  gourmand: { eyes: ['M152 140Q163 122 174 140M218 140Q229 122 240 140', 'none'], mouth: ['M172 155C172 194 220 194 220 155H172Z', COL.noir], tongue: ['M199 176C202 192 221 192 219 174C215 167 202 167 199 176Z', 1], cheek: 1.2 },
  dodo: { eyes: ['M152 133Q163 145 174 133M218 133Q229 145 240 133', 'none'], mouth: ['M186 167Q196 174 206 167', 'none'], tongue: ['M190 172C193 170 200 170 203 172C200 176 193 176 190 172Z', 0], cheek: 1.15 }
};
async function mood(el, m) {
  await ready;
  const M = MOODS[m], eyes = $('.eyes', el), mouth = $('.mouth', el), tongue = $('.tongue', el);
  if (!eyes) return;
  const close = [eyes, mouth, tongue].map(p => anim(p, [{ transform: 'none' }, { transform: 'scale(1,.08)' }], { duration: 110, easing: 'ease-in', fill: 'forwards' }));
  await close[0].finished;
  eyes.setAttribute('d', M.eyes[0]); eyes.setAttribute('fill', M.eyes[1]);
  mouth.setAttribute('d', M.mouth[0]); mouth.setAttribute('fill', M.mouth[1]);
  tongue.setAttribute('d', M.tongue[0]); tongue.style.opacity = M.tongue[1];
  $$('.cheek', el).forEach(c => c.style.scale = M.cheek);
  close.forEach(a => a.cancel());
  [eyes, mouth, tongue].forEach((p, i) => anim(p, [{ transform: 'scale(1,.08)' }, { transform: 'none' }], { duration: 520, delay: i * 40, easing: SPRING }));
}
/* clignement de temps en temps (yeux ouverts seulement) */
function blinker(el, getMood) {
  const go = async () => {
    await wait(rnd(2200, 5200));
    const e = $('.eyes', el);
    if (e && getMood() === 'curieux' && !RM.matches) await anim(e, [{ transform: 'none' }, { transform: 'scale(1,.1)', offset: .5 }, { transform: 'none' }], { duration: 220 }).finished;
    go();
  };
  ready.then(go);
}

/* ============ nappages : chocolat ou crème qui ondule, la houle monte quand on défile ============ */
let boost = 0, lastY = scrollY;
addEventListener('scroll', () => { boost = Math.min(2.2, boost + Math.abs(scrollY - lastY) * .006); lastY = scrollY; }, { passive: true });
loop(document.body, dt => { boost *= Math.pow(.25, dt); });
$$('.nappe:not(.crown)').forEach(el => { // la couronne du héros est la rivière de assets/riviere.js
  const a = el.dataset.a, b = el.dataset.b, drips = !!el.dataset.drips, ph = rnd(0, 6);
  const svg = document.createElementNS(NS, 'svg'); svg.setAttribute('preserveAspectRatio', 'none'); el.appendChild(svg);
  if (!el.classList.contains('crown')) el.style.background = b;
  svg.innerHTML = `<path fill="${a}" opacity=".5"/><path fill="${a}"/>${drips ? `<path fill="${a}"/><g fill="${a}"></g>` : ''}`;
  const [po, pn, pd, gd] = svg.children;
  let W = 1, H = 1, t = rnd(0, 20), D = [], falls = [];
  new ResizeObserver(() => {
    W = el.clientWidth; H = el.clientHeight; svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    if (drips) { D = []; for (let x = rnd(30, 90); x < W - 20; x += rnd(90, 190)) D.push({ x, w: rnd(12, 20), L0: rnd(10, 30), sp: rnd(.5, 1.1), ph: rnd(0, 6), was: 0 }); }
  }).observe(el);
  const base = () => drips ? 44 : H * .42;
  const n = (x, k) => base() + k * (9 * Math.sin(x * .0105 + t * .7 + ph) + 5 * Math.sin(x * .023 - t * 1.1 + ph * 2) + 2.5 * Math.sin(x * .05 + t * 1.7));
  const o = (x, k) => base() + 16 + k * (10 * Math.sin(x * .009 - t * .55 + ph + 1) + 6 * Math.sin(x * .02 + t * .9));
  loop(el, dt => {
    t += RM.matches ? 0 : dt;
    const k = 1 + boost * .9;
    let d1 = `M0 -2H${W}`, d2 = d1;
    for (let x = W; x >= -10; x -= 12) { d1 += `L${x} ${o(Math.max(0, x), k).toFixed(1)}`; d2 += `L${x} ${n(Math.max(0, x), k).toFixed(1)}`; }
    po.setAttribute('d', d1 + 'Z'); pn.setAttribute('d', d2 + 'Z');
    if (!drips) return;
    let dd = '';
    for (const q of D) {
      const y = n(q.x, k) - 3, s = Math.sin(t * q.sp + q.ph), L = q.L0 + 12 + 12 * s * (1 + boost * .5), r = q.w / 2;
      dd += `M${q.x - r - 7} ${y - 6}Q${q.x - r} ${y - 4} ${q.x - r} ${y + 4}V${y + L}a${r} ${r} 0 0 0 ${q.w} 0V${y + 4}Q${q.x + r} ${y - 4} ${q.x + r + 7} ${y - 6}Z`;
      if (q.was < .97 && s >= .97 && !RM.matches) falls.push({ x: q.x, y: y + L + r * .6, vy: 30, r: r * .62 });
      q.was = s;
    }
    pd.setAttribute('d', dd);
    falls = falls.filter(f => { f.vy += 900 * dt; f.y += f.vy * dt; return f.y < H + 20; });
    gd.innerHTML = falls.map(f => `<ellipse cx="${f.x}" cy="${f.y.toFixed(1)}" rx="${f.r.toFixed(1)}" ry="${(f.r * (1 + Math.min(.6, f.vy / 900))).toFixed(1)}" opacity="${clamp(1 - (f.y - 60) / (H - 40), 0, 1).toFixed(2)}"/>`).join('');
  });
});

/* ============ 01 · HÉROS : toque vivante, titre qui saute, pâtisseries en orbite ============ */
(() => {
  const hero = $('#haut'), stage = $('#stage'), logo = $('#heroLogo'), bub = $('#heroBub'), orbit = $('#orbit'), h1 = $('#h1');
  if (!hero) return;
  const titre = h1.textContent.replace(/\s+/g, ' ').trim();
  // titre : chaque lettre saute quand on passe dessus
  const parts = [...h1.childNodes];
  h1.textContent = '';
  parts.forEach(nd => {
    if (nd.nodeType !== 3) { h1.appendChild(nd.cloneNode()); return; }
    nd.textContent.split(/([  ])/).forEach(w => {
      if (!w) return; if (w === ' ' || w === ' ') { h1.append(w); return; }
      const g = document.createElement('span'); g.style.cssText = 'display:inline-block;white-space:nowrap';
      for (const ch of w) { const s = document.createElement('span'); s.className = 'hl'; s.textContent = ch; g.appendChild(s); }
      h1.appendChild(g);
    });
  });
  h1.setAttribute('aria-label', titre);
  $$('.hl', h1).forEach((s, i) => {
    s.setAttribute('aria-hidden', 'true');
    s.addEventListener('pointerenter', () => { if (s._a && s._a.playState === 'running') return; s._a = anim(s, [{ transform: 'none' }, { transform: 'translateY(-16px) rotate(-8deg) scale(1.08,.94)', offset: .35 }, { transform: 'translateY(3px) scale(1.06,.92)', offset: .7 }, { transform: 'none' }], { duration: 560, easing: 'ease-out' }); });
    anim(s, [{ transform: 'translateY(40px) scale(.6)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 700, delay: 200 + i * 35, easing: SPRING, fill: 'backwards' });
  });
  const say = (txt, x, y) => {
    bub.textContent = txt;
    // La bulle est un enfant du héros, pas de la scène : on la pose à 62 % / 6 % de la scène.
    const rs = stage.getBoundingClientRect(), rh = hero.getBoundingClientRect();
    bub.style.left = (rs.left - rh.left + rs.width * .62) + 'px'; bub.style.top = (rs.top - rh.top + rs.height * .06) + 'px';
    anim(bub, [{ transform: 'translate(0,10px) scale(0) rotate(-12deg)', opacity: 1 }, { transform: 'translate(0,0) scale(1) rotate(-5deg)', opacity: 1, offset: .2 }, { transform: 'translate(0,-6px) scale(1) rotate(-5deg)', opacity: 1, offset: .82 }, { transform: 'translate(0,-16px) scale(.8)', opacity: 0 }], { duration: 1700, easing: 'ease-out' });
  };
  const hop = () => { logo.classList.remove('hop'); void logo.offsetWidth; logo.classList.add('hop'); };
  logo.addEventListener('click', () => {
    hop(); const r = logo.getBoundingClientRect();
    burst(r.left + r.width / 2, r.top + r.height * .3, 26, { shape: 'crumb', colors: [COL.citron, COL.doree, COL.citron], power: 1.2 });
    say(pick(JSON.parse(hero.dataset.phrases || 'null') || ['Bake it healthy & easy !', 'On cuisine ?', 'Coucou !', 'Moins sucré, aussi bon !']));
  });
  // la toque se penche vers le pointeur
  let tx = 0, ty = 0, cx = 0, cy = 0;
  hero.addEventListener('pointermove', e => { const r = stage.getBoundingClientRect(); tx = clamp((e.clientX - r.left - r.width / 2) / r.width, -1, 1); ty = clamp((e.clientY - r.top - r.height / 2) / r.height, -1, 1); });
  hero.addEventListener('pointerleave', () => { tx = ty = 0; });
  // orbite de pâtisseries ; on peut en glisser une dans la bouche de la toque
  const ORB = ['eclair', 'macaron-rose', 'chou', 'tartelette', 'croissant', 'cupcake', 'macaron-citron', 'cannele'];
  const angs = [-78, -38, 4, 44, 86, 128, 206, 244];
  const P = ORB.map((n, i) => {
    const im = document.createElement('img'); im.src = pat(n); im.alt = ''; im.draggable = false; im.style.setProperty('--w', (i % 3 ? 70 : 84) + 'px'); orbit.appendChild(im);
    const o = { im, a: angs[i] * Math.PI / 180, x: 0, y: 0, vx: 0, vy: 0, drag: null, gone: false, ph: rnd(0, 6), w: i % 3 ? 70 : 84 };
    im.addEventListener('pointerdown', e => { if (o.gone) return; e.preventDefault(); im.setPointerCapture(e.pointerId); o.drag = { dx: e.clientX - o.x, dy: e.clientY - o.y }; im.style.cursor = 'grabbing'; });
    im.addEventListener('pointermove', e => { if (o.drag) { o.x = e.clientX - o.drag.dx; o.y = e.clientY - o.drag.dy; } });
    const up = () => {
      if (!o.drag) return; o.drag = null; im.style.cursor = '';
      const hr = hero.getBoundingClientRect(), lr = logo.getBoundingClientRect(), mx = lr.left - hr.left + lr.width * .52, my = lr.top - hr.top + lr.height * .55;
      if (Math.hypot(o.x + o.w / 2 - mx, o.y + o.w / 2 - my) < lr.width * .3) eat(o, mx, my);
    };
    im.addEventListener('pointerup', up); im.addEventListener('pointercancel', up);
    return o;
  });
  async function eat(o, mx, my) {
    o.gone = true;
    await mood(logo, 'gourmand');
    const hr = hero.getBoundingClientRect();
    await anim(o.im, [{ transform: `translate(${o.x}px,${o.y}px)` }, { transform: `translate(${mx - o.w / 2}px,${my - o.w / 2}px) scale(.2)`, opacity: .3 }], { duration: 260, easing: 'ease-in', fill: 'forwards' }).finished;
    o.im.style.opacity = 0;
    burst(hr.left + mx, hr.top + my, 22, { shape: 'crumb', colors: CRUMBS, power: .9 });
    hop(); say(pick(['Miam !', 'Trop bon !', 'Slurp !']));
    await wait(1400); mood(logo, 'ravi');
    await wait(1200);
    o.im.getAnimations().forEach(a => a.cancel()); o.gone = false; o.im.style.opacity = '';
    const c = center(); o.x = c.x; o.y = c.y; o.vx = o.vy = 0;
    anim(o.im, [{ scale: 0 }, { scale: 1 }], { duration: 600, easing: SPRING });
  }
  function center() { const hr = hero.getBoundingClientRect(), r = stage.getBoundingClientRect(); return { x: r.left - hr.left + r.width / 2, y: r.top - hr.top + r.height / 2 - 10 }; }
  let t = 0;
  loop(hero, dt => {
    t += dt;
    cx += (tx - cx) * Math.min(1, dt * 4); cy += (ty - cy) * Math.min(1, dt * 4);
    logo.style.transform = `rotate(${(cx * 7).toFixed(2)}deg) translate(${(cx * 10).toFixed(1)}px,${(cy * 8).toFixed(1)}px)`;
    const c = center(), small = innerWidth < 860, R = small ? Math.min(innerWidth * .44, 190) : 270, RY = small ? 175 : 225, hw = hero.clientWidth;
    for (const o of P) {
      if (o.gone || o.drag) { if (o.drag) o.im.style.transform = `translate(${o.x}px,${o.y}px) rotate(-8deg) scale(1.12)`; continue; }
      const a = o.a + (RM.matches ? 0 : t * .05);
      const gx = clamp(c.x + Math.cos(a) * R - o.w / 2, 4, hw - o.w - 4), gy = c.y + Math.sin(a) * RY - o.w / 2 + Math.sin(t * 1.3 + o.ph) * 8;
      o.vx += ((gx - o.x) * 40 - o.vx * 7) * dt; o.vy += ((gy - o.y) * 40 - o.vy * 7) * dt;
      if (!o.x && !o.y) { o.x = gx; o.y = gy; }
      o.x += o.vx * dt; o.y += o.vy * dt;
      o.im.style.transform = `translate(${o.x.toFixed(1)}px,${o.y.toFixed(1)}px) rotate(${(Math.sin(t * .9 + o.ph) * 10).toFixed(1)}deg)`;
    }
  });
})();

/* ============ 20 · MER DE CHOCOLAT ============
   Surface en ressorts couplés + houle. Deux nappes (lait derrière, noir devant) ; entre les deux,
   une tentacule Crochet sort de temps en temps. Les pâtisseries flottent et plongent au clic. */
(() => {
  const el = $('#sea');
  if (!el) return;
  const back = $('.back', el), front = $('.front', el), rise = $('#rise');
  const FL = [['eclair', 92], ['macaron-rose', 66], ['chou', 76], ['madeleine', 74], ['donut', 72], ['macaron-choco', 62], ['croissant', 86]];
  const floats = FL.map(([n, w], i) => { const im = document.createElement('img'); im.className = 'float'; im.src = pat(n); im.alt = ''; im.draggable = false; im.style.setProperty('--w', w + 'px'); el.appendChild(im); return { im, f: i / FL.length + rnd(-.03, .03), d: -1, w, sp: rnd(.008, .016) }; });
  let W = 1, H = 1, N = 0, h = [], v = [], t = 0, acc = 0, drops = [], riseX = -1, riseUp = false;
  const base = () => H * .4;
  function resize() { W = el.clientWidth; H = el.clientHeight; floats.forEach(f => { f.w = f.im.offsetWidth || f.w; }); const n = Math.max(24, Math.round(W / 10)); if (n !== N) { N = n; h = new Array(N).fill(0); v = new Array(N).fill(0); } }
  new ResizeObserver(resize).observe(el); resize();
  const amb = x => RM.matches ? 0 : 6 * Math.sin(x * .0095 + t * 1.1) + 4 * Math.sin(x * .024 - t * .8) + 2 * Math.sin(x * .05 + t * 1.6);
  const surf = x => { const f = clamp(x / W * (N - 1), 0, N - 1), i = Math.floor(f), j = Math.min(N - 1, i + 1), a = f - i; return base() + h[i] * (1 - a) + h[j] * a + amb(x); };
  const poke = (x, dv, wd = 2) => { const c = Math.round(clamp(x / W * (N - 1), 0, N - 1)); for (let k = -wd; k <= wd; k++) { const i = c + k; if (i >= 0 && i < N) v[i] += dv * (1 - Math.abs(k) / (wd + 1)); } };
  function splash(x, n = 12, p = 1) { poke(x, 10 * p, 3); for (let i = 0; i < n; i++) drops.push({ x: x + rnd(-10, 10), y: surf(x) - 2, vx: rnd(-170, 170) * p, vy: -rnd(240, 560) * p, r: rnd(2.5, 7.5) }); }
  function phys() {
    for (let i = 0; i < N; i++) { v[i] += -.028 * h[i] - .04 * v[i]; h[i] += v[i]; }
    for (let p = 0; p < 4; p++) for (let i = 1; i < N - 1; i++) { const d = .22 * (h[i - 1] + h[i + 1] - 2 * h[i]); v[i] += d; }
  }
  let lp = null;
  el.addEventListener('pointermove', e => {
    const q = local(e, el), now = performance.now();
    if (lp) { const dt = Math.max(8, now - lp.t) / 1000, vy = (q.y - lp.y) / dt, vx = (q.x - lp.x) / dt, s = surf(q.x); if (q.y > s - 50 && q.y < s + 40) { poke(q.x, clamp(vy * .018, -7, 7) + Math.min(3, Math.abs(vx) * .002), 2); if (Math.abs(vy) > 900 && Math.random() < .5) splash(q.x, 4, .55); } }
    lp = { x: q.x, y: q.y, t: now };
  });
  el.addEventListener('click', e => { const q = local(e, el); splash(q.x, 14, 1); });
  // Ajout Chou'zy : un appui fait éclater la pâtisserie en quelques gouttes autour d'elle (explosion de la bibliothèque,
  // assets/bibliotheque/outils/explosion.js, chargée à la demande par l'importmap de la page).
  // pointerdown et pas click : une pâtisserie qui flotte peut glisser sous le doigt entre l'appui et le relâchement.
  floats.forEach(f => f.im.addEventListener('pointerdown', e => {
    if (e.button !== 0) return;
    e.stopPropagation();
    splash(local(e, el).x, 6, .5);
    import('/assets/bibliotheque/outils/explosion.js').then(m => m.exploser(f.im)).catch(() => {});
  }));
  // Le clic ne doit pas éclabousser une seconde fois la mer sous la pâtisserie.
  floats.forEach(f => f.im.addEventListener('click', e => e.stopPropagation()));
  // la tentacule qui sort de la mer (sans dépasser le haut de la mer, qui la couperait : pied enfants de 300 px, mobile)
  async function peek() {
    await wait(rnd(3500, 7000));
    if (!RM.matches && el.getBoundingClientRect().top < innerHeight) {
      riseX = rnd(W * .15, W * .85); riseUp = true;
      const y0 = base() + 40, y1 = Math.max(6, base() - 150), flip = Math.random() < .5 ? -1 : 1;
      rise.style.left = (riseX - 43) + 'px';
      splash(riseX, 8, .7);
      await anim(rise, [{ transform: `translateY(${y0}px) scaleX(${flip}) rotate(0)` }, { transform: `translateY(${y1}px) scaleX(${flip}) rotate(-6deg)`, offset: .3 }, { transform: `translateY(${y1 + 6}px) scaleX(${flip}) rotate(8deg)`, offset: .55 }, { transform: `translateY(${y1}px) scaleX(${flip}) rotate(-5deg)`, offset: .75 }, { transform: `translateY(${y0}px) scaleX(${flip}) rotate(0)` }], { duration: 3000, easing: 'ease-in-out' }).finished;
      splash(riseX, 6, .5); riseUp = false;
    }
    peek();
  }
  peek();
  const wave = (c, col, off, k, sp) => {
    c.fillStyle = col; c.beginPath(); c.moveTo(0, H);
    for (let x = 0; x <= W + 8; x += 8) { const i = Math.round(clamp(x / W * (N - 1), 0, N - 1)); c.lineTo(x, base() + off + h[i] * k + (RM.matches ? 0 : 7 * Math.sin(x * .008 - t * sp) + 4 * Math.sin(x * .03 + t * .7))); }
    c.lineTo(W, H); c.fill();
  };
  loop(el, dt => {
    t += dt; acc += dt;
    let n = 0; while (acc > 1 / 60 && n < 4) { phys(); acc -= 1 / 60; n++; }
    const { ctx: b } = fit(back, W, H); b.clearRect(0, 0, W, H);
    wave(b, 'rgba(144,111,78,.55)', -26, .3, .7);
    wave(b, COL.lait, -12, .5, 1.05);
    const { ctx: c } = fit(front, W, H); c.clearRect(0, 0, W, H);
    c.fillStyle = COL.noir; c.beginPath(); c.moveTo(0, H);
    for (let x = 0; x <= W + 6; x += 6) c.lineTo(x, surf(x));
    c.lineTo(W, H); c.fill();
    c.save(); c.lineCap = 'round'; c.setLineDash([80, 60, 20, 90]); c.lineDashOffset = -t * 34;
    c.strokeStyle = 'rgba(241,226,200,.32)'; c.lineWidth = 3; c.beginPath();
    for (let x = 0; x <= W; x += 6) { const y = surf(x) + 7; x ? c.lineTo(x, y) : c.moveTo(x, y); } c.stroke();
    c.setLineDash([26, 130]); c.lineDashOffset = t * 22; c.strokeStyle = 'rgba(234,169,81,.3)'; c.lineWidth = 2; c.beginPath();
    for (let x = 0; x <= W; x += 6) { const y = surf(x) + 18; x ? c.lineTo(x, y) : c.moveTo(x, y); } c.stroke(); c.restore();
    drops = drops.filter(d => { d.vy += 1300 * dt; d.x += d.vx * dt; d.y += d.vy * dt; if (d.vy > 0 && d.y > surf(d.x)) { poke(d.x, Math.min(14, d.vy * .01 + d.r * .6), 2); return false; } return d.x > -20 && d.x < W + 20; });
    for (const d of drops) {
      const sp = Math.hypot(d.vx, d.vy), st = 1 + Math.min(.8, sp / 1000);
      c.fillStyle = COL.noir; c.beginPath(); c.ellipse(d.x, d.y, d.r * st, d.r / Math.sqrt(st), Math.atan2(d.vy, d.vx), 0, 7); c.fill();
      c.fillStyle = 'rgba(241,226,200,.5)'; c.beginPath(); c.arc(d.x - d.r * .3, d.y - d.r * .35, d.r * .28, 0, 7); c.fill();
    }
    for (const f of floats) {
      // Pendant son explosion, la pâtisserie reste sur place au lieu de continuer à glisser.
      if (!RM.matches && !f.im.dataset.explosion) f.f += f.sp * dt;
      if (f.f > 1.1) f.f = -.1;
      const x = f.f * W, slope = (surf(x + 14) - surf(x - 14)) / 28;
      let dy = 0;
      if (f.d >= 0) { f.d += dt; if (f.d < .3) dy = ease.inOut(f.d / .3) * f.w * .7; else { if (!f.pop) { f.pop = 1; splash(x, 10, .9); } const u = f.d - .3; dy = f.w * .7 * Math.exp(-u * 5) * Math.cos(u * 11); if (u > 1.4) { f.d = -1; f.pop = 0; } } }
      const y = surf(x) - f.w * .62 + dy + Math.sin(t * 2 + f.f * 9) * 2;
      f.im.style.transform = `translate(${(x - f.w / 2).toFixed(1)}px,${y.toFixed(1)}px) rotate(${(Math.atan(slope) * 57 + Math.sin(t * 1.6 + f.f * 7) * 5).toFixed(1)}deg)`;
    }
  });
})();

return { COL, CRUMBS, PAT, pat, ready, mood, blinker, MOODS };
})();
