-- Optional sample stories, matching the design. Import after modred.sql.
-- The sample writers cannot log in.
USE modred;

INSERT INTO users (id,email,password_hash,pen_name,bio) VALUES (9001,'samplea@example.invalid','!','Sample Writer A','Sample account.');
INSERT INTO users (id,email,password_hash,pen_name,bio) VALUES (9002,'sampleb@example.invalid','!','Sample Writer B','Sample account.');
INSERT INTO users (id,email,password_hash,pen_name,bio) VALUES (9003,'samplec@example.invalid','!','Sample Writer C','Sample account.');
INSERT INTO users (id,email,password_hash,pen_name,bio) VALUES (9004,'sampled@example.invalid','!','Sample Writer D','Sample account.');
INSERT INTO works (id,author_id,type,title,summary,genre,status) VALUES (9001,9001,'story','The Last Train Home','','Mystery','published');
INSERT INTO chapters (id,work_id,number,title,status,published_at) VALUES (9001,9001,1,'The empty station','published',NOW());
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9001,1,'The station was empty, but someone had left a lamp burning. Meera set down her bag and listened. Far along the track, a whistle answered the wind.');
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9001,2,'She had promised to be home before the rains. Now the first drops were tapping on the tin roof, and the timetable on the wall was ten years old.');
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9001,3,'Then the lamp moved.');
INSERT INTO works (id,author_id,type,title,summary,genre,status) VALUES (9002,9003,'novel','River of Paper Boats','Two friends follow an old map through the monsoon.','Adventure','published');
INSERT INTO chapters (id,work_id,number,title,status,published_at) VALUES (9002,9002,1,'The Map in the Drawer','published',NOW());
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9002,1,'The map was folded inside an old tax receipt.');
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9002,2,'Ravi turned it over twice before he showed it to anyone.');
INSERT INTO chapters (id,work_id,number,title,status,published_at) VALUES (9003,9002,2,'Where the Water Rises','published',NOW());
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9003,1,'By morning the river had climbed three steps.');
INSERT INTO works (id,author_id,type,title,summary,genre,status) VALUES (9003,9004,'story','A Window in the Rain','','Romance','published');
INSERT INTO chapters (id,work_id,number,title,status,published_at) VALUES (9004,9003,1,'A Window in the Rain','published',NOW());
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9004,1,'Every evening at six, the window across the lane opened.');
INSERT INTO works (id,author_id,type,title,summary,genre,status) VALUES (9004,9001,'novel','The Clockmaker''s Garden','','Fantasy','published');
INSERT INTO chapters (id,work_id,number,title,status,published_at) VALUES (9005,9004,1,'The first key','published',NOW());
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9005,1,'Nothing in the garden grew until someone wound it.');
INSERT INTO works (id,author_id,type,title,summary,genre,status) VALUES (9005,9002,'story','Lanterns at Low Tide','','Horror','published');
INSERT INTO chapters (id,work_id,number,title,status,published_at) VALUES (9006,9005,1,'Lanterns at Low Tide','published',NOW());
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9006,1,'The lanterns came in with the tide, and nobody had lit them.');
INSERT INTO works (id,author_id,type,title,summary,genre,status) VALUES (9006,9003,'story','Letters from the Hill','','Drama','published');
INSERT INTO chapters (id,work_id,number,title,status,published_at) VALUES (9007,9006,1,'Letters from the Hill','published',NOW());
INSERT INTO paragraphs (chapter_id,position,text) VALUES (9007,1,'The first letter arrived a week after she left.');
