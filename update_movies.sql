-- Run this if you already imported schema.sql previously and just want to refresh
-- the movie posters and YouTube trailer links.
USE cinemabook;

UPDATE movies SET poster_url='https://image.tmdb.org/t/p/w500/q7M2sBA3T5L8eybFvZQOE3ab2vw.jpg',
  trailer_url='https://www.youtube.com/embed/OKBMCL-frPU' WHERE title='Vikram Veera';
UPDATE movies SET poster_url='https://image.tmdb.org/t/p/w500/3qKY58NpFYUgGiTQE0wlV7javEQ.jpg',
  trailer_url='https://www.youtube.com/watch?v=Po3jStA673E' WHERE title='Leo';
UPDATE movies SET poster_url='https://image.tmdb.org/t/p/w500/5OUjk7OuTvLXxeMNkdYBNXrjN5j.jpg',
  trailer_url='https://www.youtube.com/watch?v=hZGR5Sj1Bfo' WHERE title='Chennai Express 2.0';
UPDATE movies SET poster_url='https://image.tmdb.org/t/p/w500/9JBEPLTPSm0c1tIxyhuq5oUiQAA.jpg',
  trailer_url='https://www.youtube.com/watch?v=D4qAQYlgZQs' WHERE title='Ponniyin Selvan: Echoes';
UPDATE movies SET poster_url='https://image.tmdb.org/t/p/w500/3oCMjXdyiKjyyAsVhSPTV2YBSWB.jpg',
  trailer_url='https://www.youtube.com/watch?v=hylIXfZeB4c' WHERE title='Amaran';
