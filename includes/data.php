<?php
/**
 * Game data. Defines island unlocks, difficulty settings and the riddle, maths and logic challenges.
 */
const TIMES=['easy'=>60,'medium'=>75,'hard'=>90];
const TREASURE_POINTS=50; // Every completed treasure awards 50 points.
const ISLANDS=[
 'beach'=>['name'=>"Explorer's Beach",'unlock'=>0,'blurb'=>'Warm sand, easy riddles and the first clues.'],
 'jungle'=>['name'=>'Hidden Jungle','unlock'=>100,'blurb'=>'Tangled vines hide harder logic.'],
 'temple'=>['name'=>'Lost Temple','unlock'=>250,'blurb'=>'Ancient guardians protect the ultimate treasure.'],
];
function C($i,$t,$d,$q,$a,$h,$x,$y){ return ['island'=>$i,'type'=>$t,'d'=>$d,'q'=>$q,'a'=>$a,'h'=>$h,'x'=>$x,'y'=>$y,'p'=>TREASURE_POINTS]; }
function challenges(): array { static $c; return $c ??= [
 'b1'=>C('beach','Riddle','easy','I have hands but cannot clap. What am I?',['clock','a clock','watch'],'You glance at me to learn the hour.',18,62),
 'b2'=>C('beach','Number puzzle','easy','The tide marks read 2, 4, 8, 16. What mark comes next?',['32'],'Each mark is double the one before.',38,74),
 'b3'=>C('beach','Riddle','easy','The more of me you take, the more you leave behind. What am I?',['footsteps','footprints','steps','footstep','footprint'],'Look at the sand behind you.',58,68),
 'b4'=>C('beach','Math puzzle','easy','The captain buried 3 chests with 12 coins each, then dug up 1 chest. How many coins stay buried?',['24'],'Two chests remain. Multiply.',80,60),
 'b5'=>C('beach','Number puzzle','medium','Carved on a rock: 3, 6, 11, 18, 27, ... What number is missing?',['38'],'The gaps grow by 2 each time: 3, 5, 7, 9...',28,40),
 'b6'=>C('beach','Hidden clue','medium','From the palm, walk 5 steps north, 3 east, then 5 south. How many steps west return you to the palm?',['3'],'North and south cancel out. Only the east steps matter.',52,46),
 'b7'=>C('beach','Math puzzle','hard','A torn map says: X x X + X = 72. Find the positive number X.',['8'],'Try numbers near 8. 8x8 is 64.',72,36),
 'b8'=>C('beach','Riddle','hard','One falls but never breaks. One breaks but never falls. Name the pair.',['night and day','day and night'],'Think about sunset and sunrise.',88,48),
 'j1'=>C('jungle','Math puzzle','medium','Three parrots: the first has 4 more feathers than the second, the second has twice the third, the third has 6. How many feathers in total?',['34'],'Third = 6, second = 12, first = 16.',20,60),
 'j2'=>C('jungle','Logic','medium','A vine spells J, F, M, A, M, ... Which letter comes next? ',['j'],'First letters of the months. Which month follows May?',42,72),
 'j3'=>C('jungle','Riddle','medium','I speak without a mouth and hear without ears. I come alive with the wind of the canyon. What am I?',['echo','an echo'],'You hear me when you shout in a cave.',64,60),
 'j4'=>C('jungle','Logic','hard','A says "B lies." B says "C lies." C says "A and B both lie." Exactly one of them tells the truth. Who?',['b'],'Assume A is honest and watch the contradiction grow.',30,36),
 'j5'=>C('jungle','Number puzzle','hard','The stone code is the sum of every two-digit number whose digits add up to 3. What is the code?',['63'],'The numbers are 12, 21 and 30.',55,34),
 'j6'=>C('jungle','Math puzzle','hard','The door reads: 9 x 9 - 9 / 9 + 9. What is the result?',['89'],'Multiply and divide first: 81 - 1 + 9.',80,50),
 't1'=>C('temple','Riddle','hard','I am taken from a mine and shut in a wooden case. I am never released, yet almost everyone uses me. What am I?',['pencil lead','pencil','graphite','lead'],'You write with me.',20,56),
 't2'=>C('temple','Number puzzle','hard','A three-digit lock: digits sum to 13, the hundreds digit is twice the units digit, the tens digit is 1 more than the units digit. What is the code?',['643'],'Let the units digit be u. Then 4u + 1 = 13.',40,70),
 't3'=>C('temple','Logic','hard','Three switches are outside a sealed room with one lamp. You enter the room once. After flipping switches, what do you feel on the bulb to learn which switch is right? (one word)',['heat','hot','warm','warmth'],'Leave one switch on for a while, then turn it off.',60,42),
 't4'=>C('temple','Number puzzle','hard','The glyphs show 1, 2, 6, 24, 120, ... What comes next?',['720'],'Multiply by 2, 3, 4, 5, and then...',78,66),
 't5'=>C('temple','Riddle','hard','The more of me there is, the less you see. What am I?',['darkness','dark','the dark'],'Torches fight me.',50,24),
]; }
