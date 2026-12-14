from PIL import Image,ImageDraw
for dim,name in (((960,640),'gps'),((4200,2800),'big')):
 im=Image.new("RGB",dim,(120,160,200))
 d=ImageDraw.Draw(im); d.rectangle((50,50,300,300),fill=(250,120,20))
 ex=im.getexif(); ex[0x010f]="Synthetic"; ex[0x0110]="Test"; ex[0x0112]=6; ex[0x9003]="2026:01:01 10:00:00"
 gps=ex.get_ifd(0x8825); gps[1]="N"; gps[2]=(46.0,30.0,0.0); gps[3]="E"; gps[4]=(9.0,48.0,0.0)
 im.save("/tmp/fx/"+name+".jpg",exif=ex,quality=92)
 if name=='gps':
  im.save('/tmp/wptools/gps.jpg',exif=ex,quality=92)
  im.save('/tmp/wptools/nogps.jpg',quality=92)
  im.save('/tmp/fx/gps.png',exif=ex)
  im.save('/tmp/fx/base.webp',exif=ex)
  with open('/tmp/fx/gps.jpg','ab') as f:f.write(b"synthetic-trailer"*30)
