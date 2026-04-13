<?php
const fontroot	= "path-to-font-folder";

$latitude	= 40;
$outfile	= "Latitude40N.pdf";
file_put_contents($outfile, CubeSundial::pdf("usletter", $latitude));


// ********************************************************************************************************************
// PAPER FOLDABLE CUBE SUNDIAL
// To do:  Trim the alphabet from the embedded fonts.  I just need the numerals, maybe "I" and "V" for roman numerals, plus "NSEW"
// To do:  Add optional "to north star-->" text label to gnomon?
// To do:  Add capacity for Southern Hemisphere Versions?
class CubeSundial{
	// PDF Metadata
	const title		= "A Cube Sundial";
	const author	= "John Krieger";
	const keywords	= "Astronomy, Education, Sundial, Printable";
	const subject	= "A paper sundial in the shape of a cube, with five functional faces, to cut out and assemble.  This version is for latitude "; // add lattext before output...

	public static function pdf($pagesize, $lat){
		self::define($pagesize, $lat);

		// Pages
		$contents			= self::cube(pagesize[0]*0.5, pagesize[1]*0.588);
		$contents			.= Paper::imprint(pagesize, self::title);
		$pages 				= [$contents];

		// Font Resources
		$resources["fonts"] = [QuicksandPDF::nick=>QuicksandPDF::url];

		// Return
		$subject	= self::subject.lattext;
		return PDFFile::print(pagesize, self::author, self::title, $subject, self::keywords, $pages, $resources);
	}
	private static function define($pagesize, $lat){
		// I'm going to go ahead with the "define constants" strategy.  For now, I find it less annoying than the "instantiate
		//  object" strategy, and the only problem would be if I want to re-generate several designs for inclusion in a single
		// set.  But I don't forsee needing to do this on-the-fly, and I can generate pre-prepared sets on my own....
		// I think this will be faster and simpler for the "normal" case of generating single designs on the fly.

		// ***** PageSize-dependent constants...
		list($width, $height) = Paper::pagesize($pagesize, "portrait");
		define("pagesize", [$width, $height]);	// Save the [width, height] for the given papersize

		// Overall layout dimensions
		define("side", 2.45*72);				// The side length of the cube, in 72nds of an inch.
		define("hs", side/2);					// The Half-side length
		define("tab", 25);  					// tab width

		// East/West Gnomon Dimensions and Positioning
		define("gup", 36);						// exposed height
		define("gwid", 70);						// width
		define("should", 10);					// shoulder width
		define("offset", 20);					// distance of dial center from face center


		// ***** Latitude-dependent constants...

		// Latitude for the Sundial
		define("lat", $lat);						// Observer's latitude, in degrees
		define("clat", cos($lat*M_PI/180));
		define("slat", sin($lat*M_PI/180));
		define("tlat", slat/clat);
		define("lattext", ($lat>0)? $lat."N" : $lat."S");

		// Meridian Gnomon Dimensions and Positioning, Dial Centers
		define("eta", 	0.45);
		define("s2", 	side*(1-eta+eta*(clat+slat)));
		define("a", 	side*(1-eta)/2/slat*(clat+slat-1));
		define("c", 	a*tlat);
		define("f", 	a + eta*side*clat);
		define("e", 	f*tlat);
		define("baselength", side - a -c);

		// Dial Centers
		define("ynorth", 	3*hs - c);
		define("ytop", 		-hs + a);
		define("ysouth", 	-hs - c);

	}


	// **************** Major Page Elements
	private static function cube($xc, $yc){
		$stream  = self::hourlines();
		$stream .= self::numberlabels();
		$stream .= self::cardinallabels();
		$stream	.= self::outline();

		// Gnomons...positioned relative to the cube...
		$stream 			.= self::northgnomon(hs+100, hs+50);
		$stream 			.= self::eastwestgnomon(-hs-100, hs-340);
		$stream 			.= self::topgnomon(hs + 50, hs - 350);
		$stream 			.= self::southgnomon(-hs - 100, hs + 150);
		return PDFGroup::transformgroup($stream, $xc, $yc, 0);
	}
	private static function eastwestgnomon($xc, $yc){
		// Measurements
		$g		 	= gwid; 		// gnomon width
		$h			= gup;			// gnomon height
		$s			= should;		// shoulder width

		$x1 = -$g-2*$s; $x2 = -$g-$s; $x3 = -$s; $x4 = $s; $x5 = $g+$s; $x6 = $g+2*$s;
		$y1 = -hs-$h; $y2 = -hs; $y3 = hs; $y4 = hs+$h;

		// Outline
		$bottom		= [[$x1, $y2], [$x2, $y2], [$x2, $y1], [$x3, $y1], [$x3, $y2], [$x4, $y2], [$x4, $y1], [$x5, $y1], [$x5, $y2], [$x6, $y2]];
		$top 		= [[$x6, $y3], [$x5, $y3], [$x5, $y4], [$x4, $y4], [$x4, $y3], [$x3, $y3], [$x3, $y4], [$x2, $y4], [$x2, $y3], [$x1, $y3]];
		$outline 	= Paper::cutline(PDFDraw::polygon(array_merge($bottom, $top)));

		// Fold Line
		$foldline	= Paper::foldline(PDFDraw::line(0, $y2, 0, $y3));

		// Gnomon Accent
		$accent		= PDFDraw::rectangle($x2, $y1, $g, 5).PDFDraw::rectangle($x4, $y1, $g, 5).PDFDraw::rectangle($x2, $y4-5, $g, 5).PDFDraw::rectangle($x4, $y4-5, $g, 5);
		$accents	= PDFPaint::fillgray($accent, 0.5);

		// **** Translate and return
		return PDFGroup::transformgroup($accents.$foldline.$outline, $xc, $yc, 0);
	}
	private static function northgnomon($xc, $yc){
		$tabs 		= self::tabcorners([e, 0], [0, f], tab/M_SQRT2);
		$outline	= PDFDraw::polyline([[-e,0], [e, 0], $tabs[0], $tabs[1], [0,f], [-$tabs[1][0], $tabs[1][1]], [-$tabs[0][0], $tabs[0][1]]]).PDFDraw::close();

		// Fold Lines
		$foldlines = PDFDraw::line(0,0,0,f).PDFDraw::polyline([[-e, 0], [0, f], [e, 0]]);

		// Gnomon Accent
		$x = e - 5*slat;
		$accent = PDFPaint::fillgray(PDFDraw::polyline([[-e, 0], [e, 0], [$x, 5], [-$x, 5]]).PDFDraw::close(), 0.5);

		// Labels
		$labels = PDFPaint::setfillcolor(0);
		$labels.= QuicksandPDF::labelxy("t        north        b", 10, e/2+3, f/2+3, "bc", -90+lat);
		$labels.= QuicksandPDF::labelxy("b        north        t", 10, -e/2-3, f/2+3, "bc", 90-lat);

		$contents = $labels.$accent.Paper::foldline($foldlines).Paper::cutline($outline);
		return PDFGroup::transformgroup($contents, $xc, $yc, 0);
	}
	private static function topgnomon($xc, $yc){
		$tabs 		= self::tabcorners([0, -f], [e, 0], tab/M_SQRT2);
		$outline	= PDFDraw::polyline([[0, f], [0, -f], $tabs[0], $tabs[1], [e, 0], [$tabs[1][0], -$tabs[1][1]], [$tabs[0][0], -$tabs[0][1]]]).PDFDraw::close();

		// Fold Lines
		$foldlines = PDFDraw::line(0,0,e, 0).PDFDraw::polyline([[0, f], [e, 0], [0, -f]]);

		// Gnomon Accent
		$y = f - 5*clat/slat;
		$accent = PDFPaint::fillgray(PDFDraw::polyline([[0, -f], [0, f], [5, $y], [5, -$y]]).PDFDraw::close(), 0.5);

		// Labels
		$labels = PDFPaint::setfillcolor(0);
		$labels.= QuicksandPDF::labelxy("s         top         n", 10,  e/2+3, f/2+3, "bc", -90+lat);
		$labels.= QuicksandPDF::labelxy("n         top         s", 10,  e/2+3, -f/2-3, "bc", 270-lat);

		$contents = $labels.$accent.Paper::foldline($foldlines).Paper::cutline($outline);
		return PDFGroup::transformgroup($contents, $xc, $yc, 0);
	}
	private static function southgnomon($xc, $yc){
		$tabs 		= self::tabcorners([e, 0], [0, f], tab/M_SQRT2);
		$outline	= PDFDraw::polyline([[-e,0], [e, 0], $tabs[0], $tabs[1], [0,f], [-$tabs[1][0], $tabs[1][1]], [-$tabs[0][0], $tabs[0][1]]]).PDFDraw::close();

		// Fold Lines
		$foldlines = PDFDraw::line(0,0,0,f).PDFDraw::polyline([[-e, 0], [0, f], [e, 0]]);

		// Gnomon Accent
		$x = e - 5*slat;
		$accent = PDFPaint::fillgray(PDFDraw::polyline([[-e, 0], [e, 0], [$x, 5], [-$x, 5]]).PDFDraw::close(), 0.5);

		// Labels
		$labels = PDFPaint::setfillcolor(0);
		$labels.= QuicksandPDF::labelxy("b       south       t", 10,  e/2+3, f/2+3, "bc", -90+lat);
		$labels.= QuicksandPDF::labelxy("t       south       b", 10,  -e/2-3, f/2+3, "bc", 90-lat);

		$contents = $labels.$accent.Paper::foldline($foldlines).Paper::cutline($outline);
		return PDFGroup::transformgroup($contents, $xc, $yc, 180);
	}

	// Parts of the Cube
	private static function outline(){
		$tt 	= tab/M_SQRT2;
		$hsptt 	= hs+$tt;
		$hsmtt 	= hs-$tt;
		$h3sptt = 3*hs+$tt;
		$h3s	= 3*hs;
		$h3smtt = 3*hs-$tt;

		$coords1 = [[-hs, -hs], [-hs, -5*hs], [hs, -5*hs], [hs, -hs], [$hsptt, -$hsptt], [$h3smtt, -$hsptt], [$h3sptt, -$hsmtt], [$h3sptt, $hsmtt]];
		$coords2 = [[$h3smtt, $hsptt], [$hsptt, $hsptt], [hs, hs], [hs, $h3s], [$hsmtt, $h3sptt], [-$hsmtt, $h3sptt], [-hs, $h3s], [-hs, hs]];
		$coords3 = [[-$hsptt, $hsptt], [-$h3smtt, $hsptt], [-$h3sptt, $hsmtt], [-$h3sptt, -$hsmtt], [-$h3smtt, -$hsptt], [-$hsptt, -$hsptt]];
		$outline = Paper::cutline(PDFDraw::polygon(array_merge($coords1, $coords2, $coords3)));

		// Fold Lines
		$foldlines = PDFDraw::rectangle(-$h3s, -hs, 3*side, side).PDFDraw::line(-hs, hs, -hs, -hs).PDFDraw::line(hs, hs, hs, -hs);
		$foldlines.= PDFDraw::line(-hs, -$h3s, hs, -$h3s).PDFDraw::line(-hs, $h3s, hs, $h3s);

		// Slots
		// It sure is goddamn annoying that I can't write a path that includes multiple transformations before stroke/filling the whole thing.  Acrobat Reader
		// forces me to stroke/fill before applying any successive transformations.  The numbers in the "bothgray" calls below should match those in the "PDFStyles::cutstyle"
		$hw = 1.5;
		$slots	= PDFPaint::bothgray(PDFDraw::rectangle(-$hw, ynorth-baselength, 2*$hw, baselength), 1, 0, 1.2);
		$slots	.= PDFPaint::bothgray(PDFDraw::rectangle(-$hw, ytop, 2*$hw, baselength), 1, 0, 1.2);
		$slots	.= PDFPaint::bothgray(PDFDraw::rectangle(-$hw, ysouth-baselength, 2*$hw, baselength), 1, 0, 1.2);
		$cx = side - offset*clat;
		$cy = -offset*slat;
		$slots .= PDFGroup::transformgroup(PDFPaint::bothgray(PDFDraw::rectangle(-$hw, -gwid/2, 2*$hw, gwid), 1, 0, 1.2), $cx, $cy, lat);
		$slots .= PDFGroup::transformgroup(PDFPaint::bothgray(PDFDraw::rectangle(-$hw, -gwid/2, 2*$hw, gwid), 1, 0, 1.2), -$cx, $cy, -lat);

		// Decorative Compass Rose
		$labels = QuicksandPDF::labelxy("W",  8, -18, 0, "mc", 0);
		$labels.= QuicksandPDF::labelxy("E",  8, 18, 0, "mc", 0);
		$rose = PDFGroup::transformgroup(self::basicrose(a*0.4).PDFPaint::setfillcolor(0).$labels, 0, -hs+a/2, 0);

		// Label for Bottom
		$labels = QuicksandPDF::labelxy("This sundial", 12,  0, -2*side-20, "mc", 180);
		$labels.= QuicksandPDF::labelxy("designed for", 12,  0, -2*side, "mc", 180);
		$labels.= QuicksandPDF::labelxy("Latitude ".lattext, 12,  0, -2*side+20, "mc", 180);
		$bottomlabel = PDFPaint::setfillcolor(0).$labels;

		return Paper::foldline($foldlines).$rose.$slots.PDFPaint::both().$outline.$bottomlabel;
	}
	private static function hourlines(){
		$halfhours = range(0.5, 9.5, 0.25);
		$in = 4;
		$hourlines = "";
		$halflines = "";

		// Trim Lines on Top/South, and North faces
		$trim = PDFPaint::strokegray(PDFDraw::rectangle(-hs+$in, -3*hs+$in, side-2*$in, 2*(side-$in)), 0, 0.5);
		$trim.= PDFPaint::strokegray(PDFDraw::rectangle(-hs+$in, hs+$in, side-2*$in, side-$in), 0, 0.5);

		// Top Horizontal Face
		$coords 	= SundialNodes::horizontalrectangle(hs-$in, side-a-$in, a, lat); //w h d lat
		$noon		= array_shift($coords);
		$hourlines 	= PDFDraw::moveto(0, ytop).PDFDraw::lineto($noon[0], ytop+$noon[1]-$in);
		foreach ($coords as $coord){
			$hourlines.= PDFDraw::moveto($coord[0], ytop+$coord[1]).PDFDraw::lineto(0, ytop).PDFDraw::lineto(-$coord[0], ytop+$coord[1]);
		}
		$coords1 	= SundialNodes::horizontalrectangle(hs-20, side-a-20, a-10, lat, $halfhours); //w h d lat
		$coords2 	= SundialNodes::horizontalrectangle(hs-$in, side-a-$in, a, lat, $halfhours); //w h d lat
		for ($i=0; $i<count($coords1); $i++){
			$coord1 = $coords1[$i];
			$coord2 = $coords2[$i];
			$halflines.= PDFDraw::moveto($coord1[0], ytop+$coord1[1]).PDFDraw::lineto($coord2[0], ytop+$coord2[1]);
			$halflines.= PDFDraw::moveto(-$coord1[0], ytop+$coord1[1]).PDFDraw::lineto(-$coord2[0], ytop+$coord2[1]);
		}

		// South Vertical Face
		$coords 	= SundialNodes::directsouthrectangle(hs-$in, c, side-c-$in, lat); // w h d lat
		$noon		= array_shift($coords);
		//$hourlines 	.= PDFDraw::moveto(0, ysouth).PDFDraw::lineto($noon[0], ysouth+$noon[1]);
		foreach ($coords as $coord){
			$hourlines.= PDFDraw::moveto($coord[0], ysouth+$coord[1]).PDFDraw::lineto(0, ysouth).PDFDraw::lineto(-$coord[0], ysouth+$coord[1]);
		}
		$coords1 	= SundialNodes::directsouthrectangle(hs-$in, c, side-c-$in, lat, $halfhours); //w h d lat
		$coords2 	= SundialNodes::directsouthrectangle(hs-20, c-10, side-c-20, lat, $halfhours); //w h d lat
		for ($i=0; $i<count($coords1); $i++){
			$coord1 = $coords1[$i];
			$coord2 = $coords2[$i];
			$halflines.= PDFDraw::moveto($coord1[0], ysouth+$coord1[1]).PDFDraw::lineto($coord2[0], ysouth+$coord2[1]);
			$halflines.= PDFDraw::moveto(-$coord1[0], ysouth+$coord1[1]).PDFDraw::lineto(-$coord2[0], ysouth+$coord2[1]);
		}

		// North Vertical Face
		$coords 	= SundialNodes::directnorthrectangle(hs-$in, side-c-$in, c-$in, lat, [4, 5, 6, 7, 8]);
		foreach ($coords as $coord){
			$hourlines.= PDFDraw::moveto($coord[0], ynorth-$coord[1]).PDFDraw::lineto(0, ynorth).PDFDraw::lineto(-$coord[0], ynorth-$coord[1]);
		}
		$coords1 	= SundialNodes::directnorthrectangle(hs-$in, side-c-$in, c-$in, lat, range(4.25, 7.75, 0.25)); //w h d lat
		$coords2 	= SundialNodes::directnorthrectangle(hs-20, side-c-20, c-15, lat, range(4.25, 7.75, 0.25)); //w h d lat
		for ($i=0; $i<count($coords1); $i++){
			$coord1 = $coords1[$i];
			$coord2 = $coords2[$i];
			$halflines.= PDFDraw::moveto($coord1[0], ynorth-$coord1[1]).PDFDraw::lineto($coord2[0], ynorth-$coord2[1]);
			$halflines.= PDFDraw::moveto(-$coord1[0], ynorth-$coord1[1]).PDFDraw::lineto(-$coord2[0], ynorth-$coord2[1]);
		}

		// East & West Vertical Face
		$l = hs - offset*sin(lat*M_PI/180);
		$r = hs + offset*sin(lat*M_PI/180);
		$t = hs - offset*cos(lat*M_PI/180);
		$b = hs + offset*cos(lat*M_PI/180);
		$g = gup;
		$in = 0;//15;
		$hours		 	= SundialNodes::directeastrectangle($l, $r, $t, $b, $g, lat);
		$halfhours	 	= SundialNodes::directeastrectangle($l-$in, $r-$in, $t-$in, $b-$in, $g, lat, range(0.5, 5.5, 1));
		foreach ($hours as $coord){
			$hourlines.= PDFDraw::moveto(hs+$t-$coord[1], -hs+$l+$coord[0]).PDFDraw::lineto(hs+$t-$coord[3], -hs+$l+$coord[2]);
			$hourlines.= PDFDraw::moveto(-hs-$t+$coord[1], -hs+$l+$coord[0]).PDFDraw::lineto(-hs-$t+$coord[3], -hs+$l+$coord[2]);
		}
		foreach ($halfhours as $coord){
			$halflines.= PDFDraw::moveto(hs+$t-$coord[1], -hs+$l+$coord[0]).PDFDraw::lineto(hs+$t-$coord[3], -hs+$l+$coord[2]);
			$halflines.= PDFDraw::moveto(-hs-$t+$coord[1], -hs+$l+$coord[0]).PDFDraw::lineto(-hs-$t+$coord[3], -hs+$l+$coord[2]);
		}


		return PDFPaint::strokegray($halflines, 0.8, 0.4).PDFPaint::strokegray($hourlines, 0, 0.4).$trim;

	}
	private static function numberlabels(){
		$textinset 	= 12;
		$mask		= "";
		$maskw		= 5.5;

		// Top Horizontal Face
		$coords 	= SundialNodes::horizontalrectangle(hs-$textinset, side-a-$textinset, a-$textinset, lat);
		$noon		= array_shift($coords);
		$labels = QuicksandPDF::labelxy("12", 11, $noon[0], ytop+$noon[1], "mc", 0);
		$mask = PDFDraw::rectangle($noon[0]-7, ytop+$noon[1]-7, 14, 14);;
		for ($i=0; $i<count($coords); $i++){
			$labels.= QuicksandPDF::labelxy($i+1,  11, $coords[$i][0], ytop+$coords[$i][1], "mc", 0);
			$labels.= QuicksandPDF::labelxy(11-$i,  11, -$coords[$i][0], ytop+$coords[$i][1], "mc", 0);
			$mask.= PDFDraw::rectangle($coords[$i][0]-$maskw, ytop+$coords[$i][1]-$maskw, 2*$maskw, 2*$maskw);
			$mask.= PDFDraw::rectangle(-$coords[$i][0]-$maskw, ytop+$coords[$i][1]-$maskw, 2*$maskw, 2*$maskw);
		}

		// South Face
		$coords 	= SundialNodes::directsouthrectangle(hs-$textinset, c-$textinset, side-c-$textinset, lat);
		$noon		= array_shift($coords);
		$labels.= QuicksandPDF::labelxy("12", 11, $noon[0], ysouth+$noon[1], "mc", 0);
		$mask.= PDFDraw::rectangle($noon[0]-7, ysouth+$noon[1]-7, 14, 14);;
		for ($i=0; $i<count($coords); $i++){
			$labels.= QuicksandPDF::labelxy($i+1,  11, -$coords[$i][0], ysouth+$coords[$i][1], "mc", 0);
			$labels.= QuicksandPDF::labelxy(11-$i,  11, $coords[$i][0], ysouth+$coords[$i][1], "mc", 0);
			$mask.= PDFDraw::rectangle($coords[$i][0]-$maskw, ysouth+$coords[$i][1]-$maskw, 2*$maskw, 2*$maskw);
			$mask.= PDFDraw::rectangle(-$coords[$i][0]-$maskw, ysouth+$coords[$i][1]-$maskw, 2*$maskw, 2*$maskw);
		}

		// North Face
		$coords 	= SundialNodes::directnorthrectangle(hs-$textinset, hs-c-$textinset, c-$textinset+4, lat, [4,5, 6, 7, 8]);
		for ($i=0; $i<count($coords); $i++){
			$labels.= QuicksandPDF::labelxy($i+4,  11, -$coords[$i][0], ynorth-$coords[$i][1], "mc", 180);
			$labels.= QuicksandPDF::labelxy(8-$i,  11, $coords[$i][0], ynorth-$coords[$i][1], "mc", 180);
			$mask.= PDFDraw::rectangle($coords[$i][0]-$maskw, ynorth-$coords[$i][1]-$maskw, 2*$maskw, 2*$maskw);
			$mask.= PDFDraw::rectangle(-$coords[$i][0]-$maskw, ynorth-$coords[$i][1]-$maskw, 2*$maskw, 2*$maskw);
		}
		$bignumbers = $labels;

		// East & West Vertical Face
		$labels = "";
		$hs = side/2;
		$l = $hs - offset*sin(lat*M_PI/180) - $textinset;
		$r = $hs + offset*sin(lat*M_PI/180) - $textinset;
		$t = $hs - offset*cos(lat*M_PI/180) - $textinset;
		$b = $hs + offset*cos(lat*M_PI/180) - $textinset;
		$g = gup;
		$coords 	= SundialNodes::directeastrectangle($l, $r, $t, $b, $g, lat);
		for ($i=0; $i<count($coords); $i++){
			$labels.= QuicksandPDF::labelxy(6+$i, 8, $hs+$t-$coords[$i][1]+$textinset,  -$hs+$l+$coords[$i][0]+$textinset, "mc", 90);
			$labels.= QuicksandPDF::labelxy(6+$i, 8, $hs+$t-$coords[$i][3]+$textinset,  -$hs+$l+$coords[$i][2]+$textinset, "mc", 90);
			$labels.= QuicksandPDF::labelxy(6-$i, 8, -$hs-$t+$coords[$i][1]-$textinset,  -$hs+$l+$coords[$i][0]+$textinset, "mc", -90);
			$labels.= QuicksandPDF::labelxy(6-$i, 8, -$hs-$t+$coords[$i][3]-$textinset,  -$hs+$l+$coords[$i][2]+$textinset, "mc", -90);
			$mask.= PDFDraw::rectangle( $hs+$t-$coords[$i][1]+$textinset-5, -$hs+$l+$coords[$i][0]+$textinset-5, 10, 10);
			$mask.= PDFDraw::rectangle( $hs+$t-$coords[$i][3]+$textinset-5, -$hs+$l+$coords[$i][2]+$textinset-5, 10, 10);
			$mask.= PDFDraw::rectangle(-$hs-$t+$coords[$i][1]-$textinset-5, -$hs+$l+$coords[$i][0]+$textinset-5, 10, 10);
			$mask.= PDFDraw::rectangle(-$hs-$t+$coords[$i][3]-$textinset-5, -$hs+$l+$coords[$i][2]+$textinset-5, 10, 10);
		}


		return PDFPaint::fillgray($mask, 1).PDFPaint::setfillcolor(0).$bignumbers.$labels;
	}
	private static function cardinallabels(){
		// Cardinal Direction Labels  (remember translations are applied first, then rotations)
		$hs			= side/2;
		$fontsize	= 14;
		$dy			= side*0.02;
		$r1			= $hs - $dy;
		$r2			= 3*$hs - $dy;
		/*
		labeler->startblock($fontsize);
		//labeler->labelxy("East", $r1, 0, "bc", 90);
		labeler->labelxy("East", $r2, $hs*slat, "bc", 90);
		//labeler->labelxy("West", -$r1, 0, "bc", -90);
		labeler->labelxy("West", -$r2, $hs*slat, "bc", -90);
		//labeler->labelxy("North", 0, $r1, "bc", 180);
		labeler->labelxy("North", 0, $hs+$dy, "tc", 180);
		//labeler->labelxy("South", 0, -$r1, "bc", 0);
		labeler->labelxy("South", 0, -$r2+16, "bc", 0);
		return labeler->finishblock();
		*/
	}

	private static function tabcorners($a, $b, $t){
		// Given a vector a->b, return coordinates for a 45° tab of thickness t on the right side of the vector
		$dx 	= $b[0]-$a[0];
		$dy 	= $b[1]-$a[1];
		$d 		= sqrt($dx*$dx+$dy*$dy);
		$tab1 	= [$a[0] + $t/$d*($dy+$dx), $a[1] + $t/$d*($dy-$dx)];
		$tab2 	= [$b[0] + $t/$d*(-$dx+$dy), $b[1] + $t/$d*(-$dx-$dy)];
		return [$tab1, $tab2];
	}			// Given a vector a->b, return coordinates for a 45° tab of thickness t on the right side of the vector
	private static function basicrose($rad){
		$d = 0.15*$rad;									// Define "inradius" of central square
		$f = ($rad/$d-1);
		$roct = $rad/( (1/(1+M_SQRT2)*$f) + 1);			// "inradius" of octagon
		$rhex = $rad/( tan(11.25*M_PI/180)*$f +1);		// "inradius" of hexadecagon
		$soct = $roct/(1+M_SQRT2);						// the half-side-length of the octagon
		$shex = $rhex*tan(11.25*M_PI/180);				// the half-side-length of the hexadecagon

		// Arrows in "Standard Orientation", i.e. pointing along x-axis....
		$cardinal	= PDFDraw::polyline( [[0,0], [$d,$d], [$rad,0], [$d,-$d], [0,0]] );
		$diag		= $d*M_SQRT2;
		$quarter	= PDFDRaw::polyline( [[$diag,0], [$roct,$soct], [$rad*0.75,0], [$roct,-$soct], [$diag,0]] );
		$t 			= $rad*0.7;
		$q 			= sqrt($roct*$roct+$soct*$soct);
		$eighth		= "";//PDFDraw::polyline( [[$q,0], [$rhex,-$shex], [$t,0], [$rhex,$shex], [$q,0]] );

		//corolla(cardinal, quarter, eighth);
		return self::corolla($cardinal, $quarter, $eighth);

	}					// basic descending hierarchy of arrows for students, drawn as polygons, enabling color fills etc.
	private static function corolla($cardinal, $quarter, $eighth){
		$fourcards	= PDFPaint::bothgray($cardinal, 1, 0, 0.2);
		$fourcards .= PDFPaint::bothgray(PDFGroup::rotate(90).$cardinal, 1, 0, 0.2);
		$fourcards .= PDFPaint::bothgray(PDFGroup::rotate(90).$cardinal, 1, 0, 0.2);
		$fourcards .= PDFPaint::bothgray(PDFGroup::rotate(90).$cardinal, 1, 0, 0.2);
		$quarters	= PDFPaint::bothgray(PDFGroup::rotate(45).$quarter, 1, 0, 0.2);
		$quarters	.= PDFPaint::bothgray(PDFGroup::rotate(90).$quarter, 1, 0, 0.2);
		$quarters	.= PDFPaint::bothgray(PDFGroup::rotate(90).$quarter, 1, 0, 0.2);
		$quarters	.= PDFPaint::bothgray(PDFGroup::rotate(90).$quarter, 1, 0, 0.2);
		//$eighths	= PDFDraw::rotate($eighth, 22.5).PDFDraw::rotate($eighth, 45).PDFDraw::rotate($eighth, 45).PDFDraw::rotate($eighth, 45);
		//$eighths	.= PDFDraw::rotate($eighth, 45).PDFDraw::rotate($eighth, 45).PDFDraw::rotate($eighth, 45).PDFDraw::rotate($eighth, 45);
		//$eighths	= PDFDRaw::bothgray($eighths, 1, 0, 0.2);

		return PDFGroup::group($fourcards.$quarters);//.$eighths;
	}

	// Archives / Deprecate
	private static function topsouthgnomon($xc, $yc){
		$outline		= PDFStyles::cutline(PDFDraw::polyline([[-f, 0], [f, 0], [e, s2], [-e, s2]]).PDFDraw::close());
		$centerline		= PDFDraw::line(0, 0, 0, s2);
		$gmark			= PDFPaint::strokegray($centerline, 0.5, 10);
		$foldline		= PDFPaint::strokegray($centerline, 0.2, 0.6);
		$trimline		= PDFDraw::polyline([[-f, 0], [0, e], [f, 0]]).PDFDraw::polyline([[-e, s2], [0, s2-f], [e, s2]]);
		$trimlines		= PDFStyles::trimline($trimline);

		// Slots
		$slotlength		= gwid + 2*should;
		$slots			= PDFStyles::cutline(PDFDraw::rectangle(s2/2-offset-1.5, s2/2-$slotlength/2, 3, $slotlength), 0, 0.5);
		$slots			.= PDFStyles::cutline(PDFDraw::rectangle(-s2/2+offset+1.5, s2/2-$slotlength/2, 3, $slotlength), 0, 0.5);

		// labels
		/*
		labeler->startblock(10);
		labeler->labelxy("top", e/2+2, s2-f/2+6, "tc", 90-lat);
		labeler->labelxy("top", -e/2-2, s2-f/2+6, "tc", -90+lat);
		labeler->labelxy("south", f/2+2, e/2+2, "bc", -lat);
		labeler->labelxy("south", -f/2-2, e/2+2, "bc", lat);
		$labels = PDFPaint::setfillcolor(0).labeler->finishblock();
		*/

		return PDFDraw::isolate(PDFGroup::translate($slots.$trimlines.$gmark.$labels.$foldline.$outline, $xc, $yc));
	}			// common top-south gnomon, with slot for intersecting east-west gnomon
}
class Base{
	// Unfinished.  Make a wedge-shaped base so the 45-degree version can be used at any latitude
	const t = 1/6;
	public static function frame1($a){
		$a2 	= $a/2;
		$a32 	= 3*$a2;
		$t		= self::t*$a;
		$l		= M_SQRT2*$a;
		$outline = PDFDraw::moveto(-$a, -$a32).PDFDraw::lineto(0, -$a2).PDFDraw::lineto($l, -$a2);
		$outline.= PDFDraw::lineto($l, $a2).PDFDraw::lineto(0, $a2).PDFDraw::lineto(-$a, $a32).PDFDraw::lineto(-$a-$t, $a32).PDFDraw::lineto(-$a-$t, $a2);
		$outline.= PDFDraw::lineto(-2*$a, $a2).PDFDraw::lineto(-2*$a, -$a2).PDFDraw::lineto(-$a-$t, -$a2).PDFDraw::lineto(-$a-$t, -$a32).PDFDraw::close();
		$outline.= PDFDraw::moveto(-$a, $a2).PDFDraw::lineto(-$a-$t, $a2).PDFDraw::moveto(-$a, -$a2).PDFDraw::lineto(-$a-$t, -$a2);

		$foldlines = PDFDraw::moveto(-$a, $a32).PDFDraw::lineto(-$a, -$a32).PDFDraw::moveto(-$a, -$a2).PDFDraw::lineto(0, -$a2).PDFDraw::lineto(0, $a2).PDFDraw::lineto(-$a, $a2);

		$latlines = "";
		for ($i=5; $i<45; $i+=5){
			$d = $a*tan($i*M_PI/180);
			$latlines .= PDFDraw::moveto(0, $a2).PDFDraw::lineto(-$a, $a2+$d).PDFDraw::lineto(-$a-$t, $a2+$d);
			$latlines .= PDFDraw::moveto(0, -$a2).PDFDraw::lineto(-$a, -$a2-$d).PDFDraw::lineto(-$a-$t, -$a2-$d);
			$latlines .= PDFDraw::moveto(-$a-$d, $a2).PDFDraw::lineto(-$a-$d, -$a2);
			$l = $a/cos($i*M_PI/180);
			$latlines .= PDFDraw::moveto($l, $a2).PDFDraw::lineto($l, -$a2);
		}

		return [$latlines, $foldlines, $outline];
	}
	public static function frame2($a){
		$a2 	= $a/2;
		$a32 	= 3*$a2;
		$t		= self::t*$a;
		$l		= M_SQRT2*$a;
		$outline = PDFDraw::moveto(-$a, -$a32).PDFDraw::lineto(0, -$a2).PDFDraw::lineto($l, -$a2);
		$outline.= PDFDraw::lineto($l, $a2).PDFDraw::lineto(0, $a2).PDFDraw::lineto(-$a, $a32);
		$outline.= PDFDraw::lineto(-2*$a, $a2).PDFDraw::lineto(-2*$a, -$a2).PDFDraw::close();
		$outline.= PDFDraw::moveto(-2*$a, $a2).PDFDraw::lineto(-$a, $a2).PDFDraw::moveto(-2*$a, -$a2).PDFDraw::lineto(-$a, -$a2);

		$foldlines = PDFDraw::moveto(-$a, $a32).PDFDraw::lineto(-$a, -$a32).PDFDraw::moveto(-$a, -$a2).PDFDraw::lineto(0, -$a2).PDFDraw::lineto(0, $a2).PDFDraw::lineto(-$a, $a2);

		$latlines = "";
		for ($i=5; $i<45; $i+=5){
			$d = $a*tan($i*M_PI/180);
			$latlines .= PDFDraw::moveto(0, $a2).PDFDraw::lineto(-$a, $a2+$d).PDFDraw::lineto(-$a-$d, $a2);
			$latlines .= PDFDraw::lineto(-$a-$d, -$a2).PDFDraw::lineto(-$a, -$a2-$d).PDFDraw::lineto(0, -$a2);
			$l = $a/cos($i*M_PI/180);
			$latlines .= PDFDraw::moveto($l, $a2).PDFDraw::lineto($l, -$a2);
		}

		return [$latlines, $foldlines, $outline];
	}
	public static function pdf($a){
		$pagesize			= [792, 612];

		// Document Metadata
		$title				= "A Cube Sundial";
		$author				= "John Krieger";
		$keywords			= "Astronomy, Education, Sundial, Printable";
		$subject			= "";

		// Pages
		list($latlines, $foldlines, $outline) = self::frame1($a);
		$contents			= PDFPaint::strokegray($latlines, 0.5, 0.5).PDFPaint::strokegray($foldlines, 0.2, 0.5).PDFPaint::strokegray($outline, 0, 1);
		$contents			= PDFGroup::transformgroup($contents, $pagesize[0]/2, $pagesize[1]/2, 0);
		//$contents			.= AstroDat::watermarkwide();


		$pages 				= [$contents];	// There's only one page, but the PDFFormer expects an array.

		// Font Resources
		//$nickname 			= labeler->nickname();
		//$url				= labeler->url();
		//$resources["fonts"] = [$nickname=>$url];
		$resources		= [];

		// Return
		return PDFFile::print($pagesize, $author, $title, $subject, $keywords, $pages, $resources);
	}

}

// ********************************************************************************************************************
// Astronomy Stuff
class AstroDat{
	// Numerical Constants
	public const DEG2RAD	= M_PI/180;
	public const RAD2DEG	= 180/M_PI;
	public const EPS 		= 23.45;
	public const COSEPS 	= 0.91740769935749;
	public const SINEPS 	= 0.39794863130761;

	// REAL MEASUREMENTS.  In miles.  Diameters are Equatorial.
	const moon			=      2158.8;
	const mars			=      4212.3;
	const earth			=      7917.5;
	const sun			=    864340;
	const earthmoon		=   [221500, 238500, 252700];
	const earthsun		=  92960000;
	const marssun		= 141000000;

	// Sunlight and Time of Day
	public static function daylength($lat, $yearfraction){
		# Assumes yearfraction from 0 - 1, corresponding to the solar year from vernal equinox to vernal equinox
		if ($lat==90){
			if ($yearfraction<0.5){
				return 24;
			} else {
				return 0;
			}
		} elseif ($lat==-90){
			if ($yearfraction<0.5){
				return 0;
			} else {
				return 24;
			}
		} else {
	        $m = -tan($lat*self::DEG2RAD)*tan(asin(self::SINEPS*sin($yearfraction*2*M_PI)));
	        $m = max(-1, min(1, $m));
	        return min(24, acos($m)*24/M_PI);
		}
	}
	public static function extremedaylength($lat){
		# Calculates the extreme for a given latitude, for the purpose of scaling the graph of day length
		if (abs($lat)>=90-self::EPS){
			return 24;
		} else {
	        $m = -tan(abs($lat)*self::DEG2RAD)*self::SINEPS/self::COSEPS;
	        return acos($m)*24/M_PI;
		}
	}
	public static function equationoftime($yearfraction){
		# ***************************************************** Radial Function for Equation of Time
		# Assumes angle as a fraction from 0 - 2pi, corresponding to the solar year from winter solstice to winter solstice
		# Returns the minutes the sun is ahead of the clock
	    $yearangle = $yearfraction*2*M_PI;
	    return 10*cos(2*$yearangle)-7.5*sin($yearangle-2*M_PI/36); # in minutes, then scaled to 17.5 min.
	}					// Given year fraction from vernal equinox, return number of minutes the sun is ahead of the clock
	public static function longitudetimecorrection($locallong, $utcoffset){
		// Given user's local longitude in degrees, and the UTC offset of the user's time zone, in hours, returns the minutes the sun is ahead of the clock.
		return ($locallong-$utcoffset*15)*4;
	} // Given local long (degrees) & UTC offset of local time zone, return number of minutes sun is ahead of clock

	// Angles
	public static function sunrisedefect($lat){
		if (abs($lat)>90-self::EPS){
			return 90;
		} else {
			return asin(self::SINEPS/cos($lat*self::DEG2RAD))*self::RAD2DEG;
		}
	}

	// Pole-Centered Projected Circular Field of Stars, for nocturnals, planispheres, and astrolabes
	public static function starfield($pole, $eta, $radeq, $radlimit){
		// Generate a projection of the northern or southern hemisphere of stars, centered on the pole, using aziumuthal perspective projection with the specified eta.

		// SCALE:  Scales the projected equator to $radeq, and crops to $radlimit
		$scale 			= $radeq * ($eta-1)/$eta; // should scale theta=90 to the displayed equator

		// ORIENTATION:  Maybe make adjustable later, but for now, assume that the y-axis of drawing lies vertically upwards (as it does in PDF, but not SVG), and
		// The NORTH pole lies at the center of the north side, with the vernal equinox lies along the positive x-axis, and
		// the SOUTH pole lies at the origin of the south side, with the vernal equinox lying on the negative x-axis....


		$dots = [];
		$starlist = json_decode(file_get_contents("/Users/johnkrieger/Dropbox/PubSysLib/stars.json"), true);
		foreach ($starlist as $star){
			if ($pole=="north"){
				$theta	= M_PI_2 - $star[0];
				$rho	= $scale*($eta*sin($theta))/($eta-1+cos($theta));
				if ($rho<$radlimit){
					$psi = 2*M_PI - $star[1];
					$x = $rho*cos($psi);
					$y = $rho*sin($psi);
					$dots[] = [$x, $y, $star[2]];
				}
			} elseif ($pole=="south"){
				$theta	= M_PI_2 + $star[0];
				$rho	= $scale*($eta*sin($theta))/($eta-1+cos($theta));
				if ($rho<$radlimit){
					$psi = $star[1];
					$x = $rho*cos($psi);
					$y = $rho*sin($psi);
					$dots[] = [$x, $y, $star[2]];
				}

			}
		}
		return $dots;
	}

	// Watermark (deprecate)
	public static function watermark(){
		return file_get_contents("/Users/johnkrieger/Dropbox/PubSysLib/lewatermark.txt");
	}
	public static function watermarkwide(){
		return file_get_contents("/media/john/Dell Data Drive/PubSysLib/watermarkwide.txt");
	}

	// Solar System to Scale
	public static function scaletoearth($earthdiam){

		// Scale measurement.  In inches
		$scale			= $earthdiam/self::earth;

		// Echo Scale Comparisons
		$format = "%30s %10s %8s\n";
		echo "\nDiameters to Scale:\n";
		printf($format, "Earth:", round($earthdiam, 2), " inches");
		printf($format, "Mars:", round($scale*self::mars, 2), " inches");
		printf($format, "Moon:", round($scale*self::moon, 2), " inches");
		printf($format, "Sun:", round($scale*self::sun/12, 1), " feet");

		echo "\nDistances scaled to Diameters:\n";
		printf($format, "Min Earth-Moon:", round($scale*self::earthmoon[0]/12, 1), " feet");
		printf($format, "Ave Earth-Moon:", round($scale*self::earthmoon[1]/12, 1), " feet");
		printf($format, "Max Earth-Moon:", round($scale*self::earthmoon[2]/12, 1), " feet");
		printf($format, "Earth-Sun:", round($scale*self::earthsun/12), " feet");
		printf($format, "Mars-Sun:", round($scale*self::marssun/12), " feet");

	}


}
class SundialNodes{
	// Rectangular Bounding Box
	public static function horizontalrectangle($w, $h, $d, $lat, $hours=[]){
		// Generate a horizontal sundial face, bounded by a rectangular bounding box of ascent h, descent d, and half-width w.
		$slat 		= sin($lat*M_PI/180);
		$coords 	= [];

		// Hours at the corners, and max hour for the latitude
		$H1			= atan($w/$h/$slat)*12/M_PI;
		$H2		 	= 12 - atan2($w/$d, $slat)*12/M_PI;
		$Hmax 		= SundialNodes::hmax($lat)+0.5;

		// Custom Hours
		if (!empty($hours)){
			// Custom Hours
			foreach ($hours as $H){
				if ($H<$H1){
					$coords[] = [$h*$slat*tan($H*M_PI/12), $h];
				} elseif ($H<$H2){
					$coords[] = [$w, $w/$slat/tan($H*M_PI/12)];
				} elseif ($H<=$Hmax){
					$coords[] = [-$d*$slat*tan($H*M_PI/12), -$d];
				}
			}
		} else {
			// All round hours from zero to max
			$H 			= 0;
			while($H<$H1){
				$coords[] = [$h*$slat*tan($H*M_PI/12), $h];
				$H++;
			}
			while($H<$H2){
				$coords[] = [$w, $w/$slat/tan($H*M_PI/12)];
				$H++;
			}
			while($H<=$Hmax){
				$coords[] = [-$d*$slat*tan($H*M_PI/12), -$d];
				$H++;
			}
		}
		return $coords;
	}
	public static function directsouthrectangle($w, $h, $d, $lat, $hours=[]){
		// Generate a horizontal sundial face, bounded by a rectangular bounding box of ascent h, descent d, and half-width w.
		$clat 		= cos($lat*M_PI/180);
		$coords 	= [];


		$H1			= atan($w/$d/$clat)*12/M_PI;
		$H2		 	= 12 - atan($w/$h/$clat)*12/M_PI;
		$Hmax 		= SundialNodes::hmax($lat)+0.5;

		if (!empty($hours)){
			foreach ($hours as $H){
				if ($H<$H1){
					$coords[] = [-$d*$clat*tan($H*M_PI/12), -$d];

				} elseif ($H<$H2){
					$coords[] = [-$w, -$w/$clat/tan($H*M_PI/12)];

				} elseif ($H<$Hmax){
					$coords[] = [$h*$clat*tan($H*M_PI/12), $h];

				}
			}
		} else {
			$H 			= 0;
			while($H<$H1){
				$coords[] = [-$d*$clat*tan($H*M_PI/12), -$d];
				$H++;
			}
			while($H<$H2){
				$coords[] = [-$w, -$w/$clat/tan($H*M_PI/12)];
				$H++;
			}
			while($H<=$Hmax){
				$coords[] = [$h*$clat*tan($H*M_PI/12), $h];
				$H++;
			}

		}
		return $coords;
	}
	public static function directnorthrectangle($w, $h, $d, $lat, $hours=[]){
		// Generate a horizontal sundial face, bounded by a rectangular bounding box of ascent h, descent d, and half-width w.
		$clat 		= cos($lat*M_PI/180);
		$coords 	= [];

		$H1			= atan($w/$d/$clat)*12/M_PI;
		$H2		 	= 12 - atan($w/$h/$clat)*12/M_PI;
		$Hmax 		= SundialNodes::hmax($lat)+0.5;
		$Hmin		= 4;
		$Hmax		= 9;

		if (!empty($hours)){
			foreach ($hours as $H){
				if ($H<$H1){
					$coords[] = [-$d*$clat*tan($H*M_PI/12), -$d];

				} elseif ($H<$H2){
					$coords[] = [-$w, -$w/$clat/tan($H*M_PI/12)];

				} elseif ($H<$Hmax){
					$coords[] = [$h*$clat*tan($H*M_PI/12), $h];

				}
			}
		} else {
			$H=0;
			while($H<$H1 && $H<$Hmax && $H>=$Hmin){
				$coords[] = [-$d*$clat*tan($H*M_PI/12), -$d];
				$H++;
			}
			while($H<$H2 && $H<$Hmax && $H>=$Hmin){
				$coords[] = [-$w, -$w/$clat/tan($H*M_PI/12)];
				$H++;
			}
			while($H<$Hmax && $H>=$Hmin){
				$coords[] = [$h*$clat*tan($H*M_PI/12), $h];
				$H++;
			}

		}
		return $coords;
	}
	public static function directeastrectangle($l, $r, $t, $b, $g, $lat, $hours=[]){
		$clat = cos($lat*M_PI/180);
		$slat = sin($lat*M_PI/180);
		$tlat = tan($lat*M_PI/180);
		$ends = [];

		if (empty($hours)){	$hours = range(0,6); }
		foreach ($hours as $h){
			$gt = $g*tan($h*M_PI/12);
			$x1 = max(-$l,  $gt/$slat - $b/$tlat);
			$y1 = max(-$b, -$gt/$clat - $l*$tlat);
			$x2 = min( $r,  $gt/$slat + $t/$tlat);
			$y2 = min( $t, -$gt/$clat + $r*$tlat);

			if ($x1>=-$l && $x1<=$r && $x2>=-$l && $x2<=$r && $y1>=-$b && $y1<=$t && $y2>=-$b && $y2<=$t){
				$ends[] = [$x1, $y1, $x2, $y2];
			}
		}
		return $ends;
	}

	// Circular Bounds
	public static function horizontalcircle($R, $c, $lat){
		// Generate a horizontal sundial face, bounded by a circle of radius r, centered at the origin, with dial center at -c
		$H 			= 0;
		$slat 		= sin($lat*M_PI/180);
		$Hmax		= SundialNodes::hmax($lat);
		$Rc			= $R/$c;
		$coords 	= [];
		while($H<$Hmax){
			$theta		= atan2($slat*sin($H*M_PI/12), cos($H*M_PI/12));
			$s			= sin($theta);
			$r			= $c*(cos($theta)+sqrt($Rc*$Rc - $s*$s));
			$coords[] 	= [$r*$s, $r*cos($theta)-$c];
			$H++;
		}
		return $coords;
	}
	public static function directsouthcircle($R, $c, $lat){
		// Generate a horizontal sundial face, bounded by a circle of radius r, centered at the origin, with dial center at -c
		$H 			= 0;
		$clat 		= cos($lat*M_PI/180);
		$Hmax		= SundialNodes::hmax($lat);
		$Rc			= $R/$c;
		$coords 	= [];
		while($H<$Hmax){
			$theta		= atan2($clat*sin($H*M_PI/12), cos($H*M_PI/12));
			$s			= sin($theta);
			$r			= $c*(cos($theta)+sqrt($Rc*$Rc - $s*$s));
			$coords[] 	= [$r*sin($theta), $c-$r*cos($theta)];
			$H++;
		}
		return $coords;
	}
	public static function directnorthcircle($R, $c, $lat){
		// Generate a horizontal sundial face, bounded by a circle of radius r, centered at the origin, with dial center at -c
		$H 			= 4;
		$clat 		= cos($lat*M_PI/180);
		$Hmax		= 9;SundialArray::hmax($lat);
		$Rc			= $R/$c;
		$coords 	= [];
		while($H<$Hmax){
			$theta		= atan2($clat*sin($H*M_PI/12), cos($H*M_PI/12));
			$s			= sin($theta);
			$r			= $c*(cos($theta)+sqrt($Rc*$Rc - $s*$s));
			$coords[] 	= [$r*sin($theta), $c-$r*cos($theta)];
			$H++;
		}
		return $coords;
	}

	// Maximum Hour Angle for a given latitude
	public static function hmax($lat){
		$arg = tan($lat*M_PI/180)*tan(23.4*M_PI/180);
		if ($arg>1){
			return 12;
		} else {
			return 12 - acos($arg)*12/M_PI;
		}
	}
}

// ********************************************************************************************************************
// Create PDF Files
class Paper{
	// This set of four should cover paper loaded into most printers in the world, with "normal" and "large" options.
	const usletter		= [8.5*72, 11*72];
	const A4			= [8.3*72, 11.7*72];
	const usledger		= [11*72, 17*72];
	const A3			= [11.7*72, 16.5*72];

	// Heading, Title, and Watermark Defaults
	const titlesize	= 18;
	const subtitlesize	= 12;
	const titlegray	= " 0.2 g ";
	const yheading		= 0.94;		// Heading position, for un-blanked printouts, as a percentage
	const ysubheading	= 0.915;		//
	const ytitle		= 0.88;		// Title position, for worksheets with blanks, as a percentage
	const ysubtitle	= 0.85;		//
	const ynamedate	= 0.92;		//
	const ywatermark	= 0.15*72;	// Watermark position, in points

	// Graphics Style Defaults
	const foldstyle	= " 0.5 w 0.5 G [1 1] 0 d ";
	const cutstyle		= " 0.8 w 0 G ";
	const gluearea		= " 0.85 g ";
	const blankstyle	= " 0.5 w 0.6 G ";

	// Return Standard Page Dimensions, in points
	public static function pagesize($papersize, $orientation){
		$size = constant("self::".$papersize);
		return ($orientation=="landscape") ? array_reverse($size) : $size;
	}

	// Return Standard Painting Styles
	public static function cutline($path){
		return self::cutstyle.$path." S ";
	}
	public static function foldline($path){
		return "q ".self::foldstyle.$path." S Q ";
	}
	public static function hourline($path){
		return "0.5 G 0.5 w ".$path."S ";
	}
	public static function trimline($path){
		return "0.7 G 0.3 w ".$path."S ";
	}
	public static function gluearea($path){
		return self::gluearea.$path."F ";
	}

	// Titles and Watermarks
	public static function imprint($pagesize, $title, $subtitle="", $blanks=false){
		// Worksheet with blanks, or printout without blanks?
		if ($blanks==true){
			// Worksheet with blanks.  Title is positioned lower, on blank, and placed in "Label" layer
			$margin 	= 0.75*72;	// Left and Right margins between page edge and name/date blanks, in points;
			$width		= 1.5*72;	// Width of Name and Date Blanks
			$ynamedate 	= self::ynamedate*$pagesize[1];
			$ytitle 	= self::ytitle*$pagesize[1];
			$blanks = PDFDraw::line($margin, $ynamedate, $margin+$width, $ynamedate);
			$blanks.= PDFDraw::line($pagesize[0]-$margin, $ynamedate, $pagesize[0]-$margin-$width, $ynamedate);
			$blanks.= PDFDraw::line($pagesize[0]/4, $ytitle, $pagesize[0]*3/4, $ytitle);
			$heading = self::blankstyle.$blanks."S ";
			$title = QuicksandPDF::labelxy($title, self::titlesize, $pagesize[0]/2, $ytitle*1.01, "bc", 0);
			if ($subtitle!=""){
				$ys = $pagesize[1]*self::ysubtitle;
				$title.= QuicksandPDF::labelxy($subtitle, self::subtitlesize, $pagesize[0]/2, $ys, "bc", 0);
			}
			$heading.= PDFGroup::optionalcontent(self::titlegray.$title."F ", "labels");

		} else {

			// Printouts without blanks.  Title is higher, and not placed in "Label" layer
			$heading = QuicksandPDF::labelxy($title, self::titlesize, $pagesize[0]/2, $pagesize[1]*self::yheading, "bc", 0);
			if ($subtitle!="") $heading.= QuicksandPDF::labelxy($subtitle, self::subtitlesize, $pagesize[0]/2, $pagesize[1]*self::ysubheading, "bc", 0);
		}
		return $heading.self::watermark($pagesize);
	}
	public static function watermark($pagesize){
		return PDFGroup::transformgroup(file_get_contents("/Users/johnkrieger/Dropbox/PubSysLib/lewatermark.txt"), $pagesize[0]/2, 10, 0);

		// Old Astronomy For Thinkers Watermark
		$base = "0.1 g -128.96 14.78 m -128.66 14.78 -128.41 15.03 -128.41 15.33 c -128.41 15.64 -128.66 15.89 -128.96 15.89 c -129.27 15.89 -129.52 15.64 -129.52 15.33 c -129.52 15.03 -129.27 14.78 -128.96 14.78 c h -125.88 12.06 m -125.58 12.06 -125.35 12.29 -125.35 12.59 c -125.35 12.88 -125.58 13.11 -125.88 13.11 c -126.17 13.11 -126.41 12.88 -126.41 12.59 c -126.41 12.29 -126.17 12.06 -125.88 12.06 c h -125.43 9.32 m -125.11 9.32 -124.86 9.58 -124.86 9.89 c -124.86 10.2 -125.11 10.46 -125.43 10.46 c -125.74 10.46 -125.99 10.2 -125.99 9.89 c -125.99 9.58 -125.74 9.32 -125.43 9.32 c h -124.59 6.26 m -124.4 6.26 -124.25 6.41 -124.25 6.59 c -124.25 6.78 -124.4 6.93 -124.59 6.93 c -124.78 6.93 -124.93 6.78 -124.93 6.59 c -124.93 6.41 -124.78 6.26 -124.59 6.26 c h -120.38 1.28 m -120.07 1.28 -119.81 1.53 -119.81 1.84 c -119.81 2.15 -120.07 2.41 -120.38 2.41 c -120.69 2.41 -120.94 2.15 -120.94 1.84 c -120.94 1.53 -120.69 1.28 -120.38 1.28 c h -123.43 -0.06 m -123.17 -0.06 -122.95 0.15 -122.95 0.42 c -122.95 0.68 -123.17 0.9 -123.43 0.9 c -123.7 0.9 -123.92 0.68 -123.92 0.42 c -123.92 0.15 -123.7 -0.06 -123.43 -0.06 c h -126.36 3.9 m -126.1 3.9 -125.89 4.12 -125.89 4.38 c -125.89 4.64 -126.1 4.85 -126.36 4.85 c -126.62 4.85 -126.83 4.64 -126.83 4.38 c -126.83 4.12 -126.62 3.9 -126.36 3.9 c h F 0.6 G 0.6 g 0.3 w -118.24 2.84 m -114.57 4.55 l -115.29 4.21 m -115.62 4.43 l -114.57 4.55 l -115.33 3.82 l -115.29 4.21 l h B 0.6 G 0.5 w 1 0 0.35 0.8 0 0 cm -104.39 3.71 m -98.09 3.71 l -96.8 0.34 m -101.22 11.88 l -105.67 0.34 l -91.13 4.61 m -92.01 4.74 -92.68 4.96 -93.12 5.27 c -93.58 5.57 -93.81 5.98 -93.81 6.52 c -93.81 7.07 -93.56 7.52 -93.05 7.87 c -92.52 8.24 -91.9 8.42 -91.18 8.42 c -90.87 8.42 -90.54 8.38 -90.19 8.28 c -89.47 7.96 l -88.75 7.49 l -91.13 4.61 m -90.24 4.48 -89.57 4.24 -89.13 3.91 c -88.6 3.5 -88.34 3.04 -88.34 2.52 c -88.34 1.94 -88.62 1.45 -89.18 1.04 c -89.74 0.64 -90.42 0.43 -91.2 0.43 c -92.13 0.43 -93.1 0.82 -94.1 1.58 c -82.67 0.41 m -82.87 0.41 -83.16 0.53 -83.55 0.77 c -83.78 0.94 -83.89 1.18 -83.89 1.49 c -83.9 12.06 l -85.51 8.39 m -82.25 8.39 l -73.25 8.37 m -74.44 8.33 -75.46 7.73 -76.31 6.57 c -76.73 5.99 -77.01 5.56 -77.16 5.26 c -77.34 8.39 m -77.34 0.43 l -66.11 8.37 m -65.04 8.37 -64.15 7.99 -63.44 7.24 c -62.71 6.47 -62.34 5.53 -62.34 4.42 c -62.34 3.31 -62.71 2.37 -63.44 1.6 c -64.2 0.81 -65.08 0.41 -66.11 0.41 c -67.1 0.41 -67.97 0.81 -68.72 1.6 c -69.46 2.38 -69.83 3.32 -69.83 4.41 c -69.83 5.51 -69.47 6.45 -68.75 7.22 c -68.01 7.99 -67.13 8.37 -66.11 8.37 c -58.19 8.42 m -58.19 0.32 l -51.87 0.41 m -51.87 5.22 l -51.87 6.12 -52.17 6.86 -52.79 7.45 c -53.4 8.04 -54.17 8.33 -55.09 8.33 c -56.01 8.33 -56.82 7.95 -57.52 7.18 c -58.1 6.55 l -43.82 8.37 m -42.75 8.37 -41.86 7.99 -41.16 7.24 c -40.42 6.47 -40.06 5.53 -40.06 4.42 c -40.06 3.31 -40.42 2.37 -41.16 1.6 c -41.91 0.81 -42.8 0.41 -43.82 0.41 c -44.82 0.41 -45.69 0.81 -46.43 1.6 c -47.17 2.38 -47.55 3.32 -47.55 4.41 c -47.55 5.51 -47.19 6.45 -46.47 7.22 c -45.72 7.99 -44.84 8.37 -43.82 8.37 c -29.62 5.45 m -29.62 6.35 -29.18 7.12 -28.31 7.74 c -27.74 8.15 -27.13 8.35 -26.45 8.35 c -25.54 8.35 -24.79 8.05 -24.2 7.45 c -23.61 6.84 -23.31 6.11 -23.3 5.26 c -23.27 0.36 l -35.81 6.19 m -35.61 6.67 -35.33 7.1 -34.98 7.49 c -34.44 8.08 -33.71 8.38 -32.77 8.39 c -32.04 8.39 -31.42 8.18 -30.92 7.76 c -30.05 7.04 -29.62 6.2 -29.62 5.26 c -29.59 0.36 l -35.92 8.39 m -35.92 0.36 l -13.2 2.7 m -13.2 0.7 l -13.2 -0.37 -13.58 -1.25 -14.34 -1.94 c -15.11 -2.65 -15.99 -3.01 -16.98 -3.01 c -17.55 -3.01 -18.08 -2.88 -18.59 -2.63 c -13.2 8.42 m -13.2 3.6 l -13.2 2.81 -13.52 2.08 -14.15 1.42 c -14.78 0.77 -15.51 0.46 -16.34 0.47 c -17.19 0.48 -17.94 0.79 -18.6 1.4 c -19.22 1.97 -19.52 2.71 -19.52 3.62 c -19.52 8.42 l -2.53 6.3 m 3.16 6.28 l -2.62 0.4 m -2.62 12.17 l 3.88 12.17 l 11.42 8.37 m 12.49 8.37 13.38 7.99 14.09 7.24 c 14.82 6.47 15.18 5.53 15.18 4.42 c 15.18 3.31 14.82 2.37 14.09 1.6 c 13.33 0.81 12.44 0.41 11.42 0.41 c 10.43 0.41 9.55 0.81 8.81 1.6 c 8.07 2.38 7.7 3.32 7.7 4.41 c 7.7 5.51 8.06 6.45 8.78 7.22 c 9.52 7.99 10.4 8.37 11.42 8.37 c 23.43 8.37 m 22.24 8.33 21.22 7.73 20.37 6.57 c 19.95 5.99 19.67 5.56 19.52 5.26 c 19.34 8.39 m 19.34 0.43 l 36.1 0.4 m 36.08 11.95 l 31.85 12.15 m 40.35 12.15 l 44.34 6.28 m 44.58 6.66 44.9 7.06 45.31 7.5 c 45.85 8.06 46.59 8.34 47.53 8.34 c 48.45 8.34 49.24 8.07 49.89 7.52 c 50.51 6.98 50.83 6.26 50.82 5.35 c 50.81 0.41 l 44.25 12.2 m 44.29 0.4 l 55.36 8.41 m 55.36 0.4 l 55.36 11.29 m 55.36 10.8 l 60.4 8.42 m 60.4 0.32 l 66.72 0.41 m 66.72 5.22 l 66.72 6.12 66.41 6.86 65.8 7.45 c 65.19 8.04 64.42 8.33 63.5 8.33 c 62.57 8.33 61.76 7.95 61.07 7.18 c 60.49 6.55 l 73.79 4.82 m 77.43 0.41 l 71.54 2.77 m 77.41 8.57 l 71.45 12.17 m 71.45 0.4 l 87.94 2.21 m 87.6 1.69 87.15 1.25 86.57 0.92 c 86 0.58 85.38 0.41 84.74 0.41 c 83.73 0.41 82.84 0.8 82.07 1.57 c 81.29 2.42 80.9 3.36 80.9 4.39 c 80.9 5.59 81.32 6.58 82.14 7.34 c 82.8 8.04 83.66 8.39 84.72 8.39 c 85.58 8.39 86.42 8.06 87.22 7.4 c 88.01 6.74 88.43 5.84 88.48 4.7 c 81.3 4.66 l 96.56 8.37 m 95.37 8.33 94.35 7.73 93.5 6.57 c 93.08 5.99 92.8 5.56 92.66 5.26 c 92.48 8.39 m 92.48 0.43 l 102.65 4.61 m 101.76 4.74 101.09 4.96 100.65 5.27 c 100.19 5.57 99.96 5.98 99.96 6.52 c 99.96 7.07 100.22 7.52 100.72 7.87 c 101.25 8.24 101.87 8.42 102.59 8.42 c 102.9 8.42 103.23 8.38 103.58 8.28 c 104.3 7.96 l 105.02 7.49 l 102.65 4.61 m 103.53 4.48 104.2 4.24 104.64 3.91 c 105.17 3.5 105.44 3.04 105.44 2.52 c 105.44 1.94 105.15 1.45 104.59 1.04 c 104.03 0.64 103.35 0.43 102.57 0.43 c 101.64 0.43 100.67 0.82 99.68 1.58 c 115.94 0.45 m 115.94 0.58 115.98 0.68 116.07 0.77 c 116.16 0.86 116.26 0.9 116.39 0.9 c 116.51 0.9 116.62 0.86 116.71 0.77 c 116.79 0.68 116.84 0.58 116.84 0.45 c 116.84 0.32 116.79 0.22 116.71 0.13 c 116.62 0.04 116.51 0 116.39 0 c 116.26 0 116.16 0.04 116.07 0.13 c 115.98 0.22 115.94 0.32 115.94 0.45 c 121.31 0.64 m 120.93 0.35 120.5 0.21 120.02 0.21 c 119.48 0.21 119.02 0.41 118.62 0.8 c 118.21 1.2 118.01 1.67 118.01 2.21 c 118.01 2.75 118.21 3.22 118.61 3.62 c 119.02 4 119.48 4.19 120 4.19 c 120.52 4.19 120.97 4.04 121.35 3.74 c 125.13 4.19 m 125.66 4.19 126.11 4 126.46 3.62 c 126.83 3.23 127.01 2.76 127.01 2.21 c 127.01 1.65 126.83 1.19 126.46 0.8 c 126.08 0.41 125.64 0.21 125.13 0.21 c 124.63 0.21 124.19 0.41 123.82 0.8 c 123.45 1.19 123.26 1.66 123.26 2.21 c 123.26 2.76 123.44 3.23 123.8 3.61 c 124.18 3.99 124.62 4.19 125.13 4.19 c 132.23 2.73 m 132.23 3.18 132.45 3.56 132.89 3.87 c 133.17 4.07 133.47 4.18 133.81 4.18 c 134.27 4.18 134.64 4.03 134.94 3.73 c 135.23 3.42 135.38 3.06 135.39 2.63 c 135.4 0.18 l 129.13 3.1 m 129.23 3.33 129.37 3.55 129.55 3.74 c 129.82 4.04 130.19 4.19 130.65 4.19 c 131.02 4.19 131.33 4.09 131.58 3.88 c 132.01 3.52 132.23 3.1 132.23 2.63 c 132.24 0.18 l 129.08 4.19 m 129.08 0.18 l S ";

		return PDFGroup::transformgroup($base, $pagesize[0]/2, self::ywatermark, 0);
	}
	// Deprecate.  I don't think I need these separately anymore ... except they have "nudge" & "fs" capability, "imprint" does not
	private static function title($pagesize, $text, $nudge=0, $fs=0){
		if ($fs==0) $fs=self::titlesize;
		$xc = $pagesize[0]/2;
		$yb = $pagesize[1]*self::ytitle + $nudge;
		return QuicksandPDF::labelxy($text, $fs, $xc, $yb, "bc", 0);
	}
	private static function subtitle($pagesize, $text, $nudge=0, $fs=0){
		if ($fs==0) $fs=self::subtitlesize;
		$xc = $pagesize[0]/2;
		$yb = $pagesize[1]*self::ysubtitle+$nudge;
		return QuicksandPDF::labelxy($fs, $text, $xc, $yb, "bc", 0);

	}


}

// PDF Construction
class PDFDraw{
	// All commands are right-padded with one space to ensure separation from the next command.
	const DEG2RAD = M_PI/180;

	// ********* Elemental PDF Commands
	// Path Construction Operators.  All page measurements are assumed to be in points (72nds of an inch) and rounded to two places.
	public static function rectangle($x, $y, $w, $h){
		return round($x, 2)." ".round($y, 2)." ".round($w, 2)." ".round($h, 2)." re ";
	}
	public static function moveto($x, $y){
		return round($x, 2)." ".round($y, 2)." m ";
	}
	public static function lineto($x, $y){
		return round($x, 2)." ".round($y, 2)." l ";
	}
	public static function curveto($x1, $y1, $x2, $y2, $x3, $y3){
		return round($x1, 2)." ".round($y1, 2)." ".round($x2, 2)." ".round($y2, 2)." ".round($x3, 2)." ".round($y3, 2)." c ";
	}
	public static function close(){
		return "h ";
	}

	// ********* Lines, Polylines, and Polygons
	public static function line($x1, $y1, $x2, $y2){
		return PDFDraw::moveto($x1, $y1).PDFDraw::lineto($x2, $y2);
	}			 // A single line segment
	public static function polyline($coords){
		// Given an array of coordinate pairs, return the polyline running from the first to the last.
		$p1 		= array_shift($coords);
		$stream 	= PDFDraw::moveto($p1[0], $p1[1]);
		foreach ($coords as $coord){
			$stream.= PDFDraw::lineto($coord[0], $coord[1]);
		}
		return $stream;
	}					// Many connected line segments
	public static function polygon($coords){
		// Like polyline, but includes a "close path" command at the end.
		$p1 		= array_shift($coords);
		$stream 	= PDFDraw::moveto($p1[0], $p1[1]);
		foreach ($coords as $coord){
			$stream.= PDFDraw::lineto($coord[0], $coord[1]);
		}
		return $stream.PDFDraw::close();
	}					 // Like polyline, but includes a "close path" command at the end
	public static function arc($xc, $yc, $r, $theta1, $theta2){
		// wouldn't this be more efficient using my "arcweight" algorithm?
		// produces a circular arc from (r, theta1) to (r, theta2)
		$ca				= cos(($theta2-$theta1)*M_PI/360);
		$rho			= $r/$ca;
		$beta			= 4*$ca/3/(1+$ca);

		$x1	= $xc + $r*cos($theta1*M_PI/180);
		$y1	= $yc + $r*sin($theta1*M_PI/180);
		$xd = $xc + $rho*cos(($theta1+$theta2)*M_PI/360);
		$yd = $yc + $rho*sin(($theta1+$theta2)*M_PI/360);
		$x4	= $xc + $r*cos($theta2*M_PI/180);
		$y4	= $yc + $r*sin($theta2*M_PI/180);
		$x2 = $x1 + $beta*($xd-$x1);
		$y2 = $y1 + $beta*($yd-$y1);
		$x3 = $x4 + $beta*($xd-$x4);
		$y3 = $y4 + $beta*($yd-$y4);

		return PDFDraw::moveto($x1, $y1).PDFDraw::curveto($x2, $y2, $x3, $y3, $x4, $y4);
	} // A circular arc.  Deprecate?
	public static function arc2($xc, $yc, $r, $theta1, $theta2){
		//$theta1 *= M_PI/180;
		//$theta2 *= M_PI/180;
		$d	= $theta2 - $theta1;
		$dx1 = $r*cos($theta1);
		$dy1 = $r*sin($theta1);
		$dx2 = $r*cos($theta2);
		$dy2 = $r*sin($theta2);

		if (abs($d)<M_PI_2) {
			list($chi, $tau) = self::arcweights(cos($d/2));
			$xa = $xc + $chi*$dx1 + $tau*$dx2;
			$ya = $yc + $chi*$dy1 + $tau*$dy2;
			$xb = $xc + $tau*$dx1 + $chi*$dx2;
			$yb = $yc + $tau*$dy1 + $chi*$dy2;
			return PDFDraw::moveto($xc+$dx1, $yc+$dy1).PDFDraw::curveto($xa, $ya, $xb, $yb, $xc+$dx2, $yc+$dy2);

		} else {
			$mx = ($dx1+$dx2)/2;
			$my = ($dy1+$dy2)/2;
			$s = $r/sqrt($mx*$mx+$my*$my);
			$dxm = $mx*$s;
			$dym = $my*$s;
			list($chi, $tau) = self::arcweights(cos($d/4));
			$xa = $xc + $chi*$dx1 + $tau*$dxm;
			$ya = $yc + $chi*$dy1 + $tau*$dym;
			$xb = $xc + $tau*$dx1 + $chi*$dxm;
			$yb = $yc + $tau*$dy1 + $chi*$dym;
			$xe = $xc + $chi*$dxm + $tau*$dx2;
			$ye = $yc + $chi*$dym + $tau*$dy2;
			$xf = $xc + $tau*$dxm + $chi*$dx2;
			$yf = $yc + $tau*$dym + $chi*$dy2;
			return PDFDraw::moveto($xc+$dx1, $yc+$dy1).PDFDraw::curveto($xa, $ya, $xb, $yb, $xc+$dxm, $yc+$dym).PDFDraw::curveto($xe, $ye, $xf, $yf, $xc+$dx2, $yc+$dy2);

		}

	} // Like arc, but subdivides (only once) if larger than 90, and uses my "arcweight" algorithm rather than calculating directly
	public static function ray($r1, $r2, $angle, $l){
		$c = cos($angle*self::DEG2RAD);
		$s = sin($angle*self::DEG2RAD);
		return PDFDraw::arrow($r1*$c, $r1*$s, $r2*$c, $r2*$s, $l);
	}			// same as "arrow", but assumes a radial arrow emanating from the origin
	public static function arrow($x1, $y1, $x2, $y2, $l, $options=[]){
		$Dx		= $x2-$x1;
		$Dy		= $y2-$y1;
		$L		= sqrt($Dx*$Dx+$Dy*$Dy);
		return PDFDraw::line($x1, $y1, $x2, $y2).PDFDraw::arrowhead($x2, $y2, $Dx/$L, $Dy/$L, $l);
		/*
		$l		= 1.7*$w/$L;				// w = width of arrowhead, l = length of arrowhead, as a fraction of total length
		$xc		= $x2 - $l*$Dx;
		$yc		= $y2 - $l*$Dy;

		$dx		= -$w/2*$Dy/$L;
		$dy		= $w/2*$Dx/$L;

		// Have the line join in the middle instead of at the tip.  Otherwise the tip can appear a bit wonky because of line caps
		$coords = [[$x1, $y1], [$xc, $yc], [$xc+$dx, $yc+$dy], [$x2, $y2], [$xc-$dx, $yc-$dy], [$xc, $yc]];
		return PDFDraw::polyline($coords).PDFDraw::close();
		*/
	}		// simple triangular arrowhead
	public static function arrowhead($x, $y, $dx, $dy, $l, $options=[]){
		//return "";
		// x, y		= coordinates of the tip of the arrowhead, in absolute units
		// dx, dy 	= cosine and sine of the arrowhead pointing direction
		// l 		= length of arrowhead, in absolute units.  The only required styling input
		// hw 		= half-width of the arrowhead, as a fraction of total arrowhead length.  Optional input
		// i 		= indent factor of the arrowhead base, as a fraction of total arrowhead length.  Optional input
		if (in_array("hw", $options)){$hw = $options["hw"];} else {$hw = 1/3;}
		if (in_array("i", $options)){$i = $options["i"];} else {$i = 1/5;}
		$p = [$x, $y];
		$d = Vector2D::diff($p, Vector2D::scale([$dx, $dy], $l));
		$c = Vector2D::sum($d, Vector2D::scale([$dx, $dy], $i*$l));
		$a = Vector2D::sum($d, Vector2D::scale([-$dy, $dx], $hw*$l));
		$b = Vector2D::sum($d, Vector2D::scale([-$dy, $dx], -$hw*$l));
		$coords = [$c, $a, $p, $b, $c];
		return PDFDraw::polyline($coords).PDFDraw::close();
	}
	public static function cross($cx, $cy, $r){
		return PDFDraw::line($cx, $cy-$r, $cx, $cy+$r).PDFDraw::line($cx-$r, $cy, $cx+$r, $cy);
	}

	// ********* Curves
	public static function circle($xc, $yc, $r){
		$b	= 4/3*(M_SQRT2-1)*$r;

		$x0 = $xc-$r;
		$x1 = $xc-$b;
		$x2 = $xc+$b;
		$x3 = $xc+$r;

		$y0 = $yc-$r;
		$y1 = $yc-$b;
		$y2 = $yc+$b;
		$y3 = $yc+$r;

		$path = PDFDraw::moveto($xc, $y0).PDFDraw::curveto($x2, $y0, $x3, $y1, $x3, $yc).PDFDraw::curveto($x3, $y2, $x2, $y3, $xc, $y3);
		return $path.PDFDraw::curveto($x1, $y3, $x0, $y2, $x0, $yc).PDFDraw::curveto($x0, $y1, $x1, $y0, $xc, $y0).PDFDraw::close();
	}		  		 // A closed circle
	public static function arcto($x1,$y1,$x2,$y2){
		// Assumes the pen is already at (x1,y1), and draws a curve to (x2,y2)
		// If (x1,y1) are equidistant from the origin, draws a circular arc around the origin from (x1,y1) to (x2,y2)
		// Is there a way to simplify cos(atan-atan)?  It's only three trig evaluations anyway...
		list($chi,$tau) = self::arcweights(cos((atan2($y1,$x1)-atan2($y2,$x2))/2));
		$xa = $chi*$x1 + $tau*$x2;
		$ya = $chi*$y1 + $tau*$y2;
		$xb = $tau*$x1 + $chi*$x2;
		$yb = $tau*$y1 + $chi*$y2;
		return PDFDraw::curveto($xa,$ya,$xb,$yb,$x2,$y2);
	}
	public static function conicsection($x1,$y1,$x2,$y2){
		// Construct a Conic Section using the Timmer Construction
	}
	// Use these if you have already calculated explicit control points
	public static function polycurve($coords){
		// Given an array of coordinates, move to the first point, then use all remaining trios to construct Bezier curvers
		$p1 		= array_shift($coords);
		$stream 	= PDFDraw::moveto($p1[0], $p1[1]);
		$n 			= count($coords)/3;
		for ($i=0; $i<$n; $i++){
			$p1 = $coords[3*$i];
			$p2 = $coords[3*$i+1];
			$p3 = $coords[3*$i+2];
			$stream.= PDFDraw::curveto($p1[0], $p1[1], $p2[0], $p2[1], $p3[0], $p3[1]);
		}
		return $stream;
	}				   // "Moveto" first point, and apply "curveto" successively to all remaining
	public static function polycurveto($coords){
		// Given an array of coordinates, move to the first point, then use all remaining trios to construct Bezier curvers
		$stream 	= "";
		$n 			= count($coords)/3;
		for ($i=0; $i<$n; $i++){
			$p1 = $coords[3*$i];
			$p2 = $coords[3*$i+1];
			$p3 = $coords[3*$i+2];
			$stream.= PDFDraw::curveto($p1[0], $p1[1], $p2[0], $p2[1], $p3[0], $p3[1]);
		}
		return $stream;
	}				   // Like polycurve but without the "moveto".  Used in astrolabe polygons
	// Visual Splines
	public static function loop($p){
		// Construct a closed loop through all points
		$stream = PDFDraw::splinethrough($p);
		$n = count($p);
		$pax = 6*$p[$n-2][0] + $p[$n-1][0] - $p[$n-3][0];
		$pay = 6*$p[$n-2][1] + $p[$n-1][1] - $p[$n-3][1];
		$pbx = 6*$p[$n-1][0] + $p[$n-2][0] - $p[0][0];
		$pby = 6*$p[$n-1][1] + $p[$n-2][1] - $p[0][1];
		$stream .= PDFDraw::curveto($pax/6, $pay/6, $pbx/6, $pby/6, $p[$i+1][0], $p[$i+1][1]);
		$pax = 6*$p[$n-1][0] + $p[0][0] - $p[$n-2][0];
		$pay = 6*$p[$n-1][1] + $p[0][1] - $p[$n-2][1];
		$pbx = 6*$p[0][0] + $p[$n-1][0] - $p[1][0];
		$pby = 6*$p[0][1] + $p[$n-1][1] - $p[1][1];
		$stream .= PDFDraw::curveto($pax/6, $pay/6, $pbx/6, $pby/6, $p[$i+1][0], $p[$i+1][1]);
		return $stream.PDFDraw::close();
	}
	public static function splinethrough($p){
		// Construct a single, stand-alone spline, beginning with the second and ending with the second-to-last,
		// using the first and the last as control points
		$n = count($p);
		$stream = PDFDraw::moveto($p[1][0],$p[1][1]);
		for ($i=1; $i<$n-2; $i++){
			// interval spanned by p[i] to p[i+1]
			$pax = 6*$p[$i][0] + $p[$i+1][0] - $p[$i-1][0];
			$pay = 6*$p[$i][1] + $p[$i+1][1] - $p[$i-1][1];
			$pbx = 6*$p[$i+1][0] + $p[$i][0] - $p[$i+2][0];
			$pby = 6*$p[$i+1][1] + $p[$i][1] - $p[$i+2][1];
			$stream .= PDFDraw::curveto($pax/6, $pay/6, $pbx/6, $pby/6, $p[$i+1][0], $p[$i+1][1]);
		}
		return $stream;
	}
	public static function splineto($p){
		// Same as "splinethrough", except it assumes the pen is already at the second point, and appends the spline
		// to an existing path.
		$n = count($p);
		$stream = "";
		for ($i=1; $i<$n-2; $i++){
			// interval spanned by p[i] to p[i+1]
			$pax = 6*$p[$i][0] + $p[$i+1][0] - $p[$i-1][0];
			$pay = 6*$p[$i][1] + $p[$i+1][1] - $p[$i-1][1];
			$pbx = 6*$p[$i+1][0] + $p[$i][0] - $p[$i+2][0];
			$pby = 6*$p[$i+1][1] + $p[$i][1] - $p[$i+2][1];
			$stream .= PDFDraw::curveto($pax/6, $pay/6, $pbx/6, $pby/6, $p[$i+1][0], $p[$i+1][1]);
		}
		return $stream;
	}
	public static function visualspline($p, $iscontinuation=false){
		// !!! Note !!!
		// Uses the "two-sided finite difference" option at the endpoints.  In other words, YOU NEED TO PROVIDE AN EXTRA
		// DATA POINT AT EACH END, and the routine will fail to draw the first and last intervals, and use the first and
		// last points only for calculating the slopes at the ends....
		// To Do:	I often want to use this as one portion of the perimeter of a closed shape.  Can I pass
		//			in an optional flag to begin with a "lineto" instead of a "moveto"?  Or just assume the pen is already
		//			at the first point and begin with a curveto?
		$stream = ($iscontinuation==true) ? PDFDraw::lineto($p[1][0], $p[1][1]) : PDFDraw::moveto($p[1][0], $p[1][1]);
		for ($i=1; $i<count($p)-2; $i++){
			// interval spanned by p[i] to p[i+1]
			$pax = 6*$p[$i][0] + $p[$i+1][0] - $p[$i-1][0];
			$pay = 6*$p[$i][1] + $p[$i+1][1] - $p[$i-1][1];
			$pbx = 6*$p[$i+1][0] + $p[$i][0] - $p[$i+2][0];
			$pby = 6*$p[$i+1][1] + $p[$i][1] - $p[$i+2][1];
			$stream .= PDFDraw::curveto($pax/6, $pay/6, $pbx/6, $pby/6, $p[$i+1][0], $p[$i+1][1]);
		}
		return $stream;
	}				// An interpolating curve through multiple points, with continuous finite-difference slopes at nodes.
	// Utility for circular arcs
	private static function arcweights($eta){
		$d = 3*$eta*(1+$eta);
		return [(2+(3-$eta)*$eta)/$d, 2/$d];
	}				 // Endpoint weights for control points for circular arcs, given eta = cos(arclength/2)

	// ************ Annotations and Special Features
	// The following are sometimes useful in special circumstances.  Consider making a special library????
	public static function tickcircle($rbase, $majorticks, $middleticks=[], $minorticks=[]){
		// Each "ticks" is a two-element array.
		// tick[0] = number of intervals into which to divide the previous interval, starting with 360 for the major ticks
		// tick[1] = radius of the end of the tick.  the tick mark will thus extend from rbase to rtick
		$tickcircle 	= "";
		$n				= $majorticks[0];
		$rtick 			= $majorticks[1];
		for ($i=0; $i<$n; $i++){
			$c = cos($i*M_PI/$n*2);
			$s = sin($i*M_PI/$n*2);
			$tickcircle .= PDFDraw::line($rbase*$c, $rbase*$s, $rtick*$c, $rtick*$s);
		}
		if (!empty($middleticks)){
			$n		*= $middleticks[0];
			$rtick 	= $middleticks[1];
			for ($i=0; $i<$n; $i++){
				if (round($i/$middleticks[0])!=$i/$middleticks[0]){
					$c = cos($i*M_PI/$n*2);
					$s = sin($i*M_PI/$n*2);
					$tickcircle .= PDFDraw::line($rbase*$c, $rbase*$s, $rtick*$c, $rtick*$s);
				}
			}
			if (!empty($minorticks)){
				$n		*= $minorticks[0];
				$rtick 	= $minorticks[1];
				for ($i=0; $i<$n; $i++){
					if (round($i/$minorticks[0])!=$i/$minorticks[0]){
						$c = cos($i*M_PI/$n*2);
						$s = sin($i*M_PI/$n*2);
						$tickcircle .= PDFDraw::line($rbase*$c, $rbase*$s, $rtick*$c, $rtick*$s);
					}
				}
			}
		}
		return $tickcircle;
	}
	public static function tickarc($rmin, $rmax, $theta1, $theta2, $dtheta){
		$path 	= "";
		$theta 	= $theta1*M_PI/180;
		$theta2 = $theta2*M_PI/180;
		$dtheta	= $dtheta*M_PI/180;
		while ($theta<=$theta2){
			$path	.= PDFDraw::line($rmin*cos($theta), $rmin*sin($theta), $rmax*cos($theta), $rmax*sin($theta));
	    	$theta	+= $dtheta;
		}
		return $path;
	}	// Deprecate?
	public static function circleray($r, $theta1, $theta2, $w){
		// Given two points, assumed to lie at the same distance from the origin, construct a single-segment Bezier curve
		// representing the circular arc from one to the other, and draw it as a ray, with an arrowhead.
		$p1 = [$r*cos($theta1*M_PI/180), $r*sin($theta1*M_PI/180)];
		$p2 = [$r*cos($theta2*M_PI/180), $r*sin($theta2*M_PI/180)];
		$r2 = Vector2D::length2($p1);
		$w2 = $r2 - ($p2[0]-$p1[0])*($p2[0]-$p1[0])/4 - ($p2[1]-$p1[1])*($p2[1]-$p1[1])/4;
		$gamma = $r2/$w2;
		$delta = 4*sqrt($w2)/3/(sqrt($r2)+sqrt($w2));
		$m = Vector2D::ave($p1, $p2);
		$d = Vector2D::scale($m, $gamma);
		$pa = [(1-$delta)*$p1[0]+$delta*$d[0], (1-$delta)*$p1[1] + $delta*$d[1]];
		$pb = [(1-$delta)*$p2[0]+$delta*$d[0], (1-$delta)*$p2[1] + $delta*$d[1]];

		// Draw the arc.  Append the reversed arc so you end where you began, and fills don't produce
		// spurious effects.
		$arc = PDFDraw::moveto($p1[0],$p1[1]).PDFDraw::curveto($pa[0],$pa[1],$pb[0],$pb[1],$p2[0],$p2[1]);
		$arc.= PDFDraw::curveto($pb[0],$pb[1],$pa[0],$pa[1],$p1[0],$p1[1]);


		// Draw the arrow pointing right, from x=r1 to x=r2, with width = w;
		$r = 6*$w; $b = 1*$w; $l = 4*$w; $hw = 4*$w;
		$L = round(sqrt( ($p2[0]-$pb[0])*($p2[0]-$pb[0]) + ($p2[1]-$pb[1])*($p2[1]-$pb[1]) ), 8);
		$del = [ ($p2[0]-$pb[0])/$L, ($p2[1]-$pb[1])/$L ];
		$c1 = [$p2[0]-$r*$del[0], $p2[1]-$r*$del[1]];
		$c2 = [$p2[0]-$b*$del[0], $p2[1]-$b*$del[1]];
		$c3 = [$p2[0]+$l*$del[0], $p2[1]+$l*$del[1]];
		$a = [$c1[0]-$hw*$del[1], $c1[1]+$hw*$del[0]];
		$b = [$c1[0]+$hw*$del[1], $c1[1]-$hw*$del[0]];
		$arrowhead = PDFDraw::polygon([$c2, $a, $c3, $b, $c2]);

		// Append the reversed arc.  It's an ugly kludge so you can fill the arrowhead without filling the space in between.
		//return $arc.PDFGroup::group($arrowhead.PDFPaint::fill());
		return $arc.$arrowhead;//.PDFDraw::polycurve([$p2, $pb, $pa, $p1]);
	}
	public static function dashedcircle($xc, $yc, $r, $n, $density){
		// assumes dashes are so small they can be drawn as straight lines.  In otherwords, it's a fragmented polygon
		// n is number of dashes and number of gaps.  a stroke begins at 0 degrees, and a gap ends at 360 degrees
		// density = 1 means dashes and gaps are equal, increase or decrease to increase or decrease the ratio of dashes to gaps
		// assumes dashes are so small they can be drawn as straight lines.  In otherwords, it's a fragmented polygon
		// starts and ends with a dash, n dashes total, n-1 gaps, all equally spaced
		$dashes = "";
		$dtheta = 2*M_PI/$n;
		$darc	= $dtheta*$density;
		$dgap	= $dtheta*(1-$density);
		for ($i=0; $i<$n; $i++){
			$a1 = $i*$dtheta + $dgap;
			$a2 = ($i+1)*$dtheta;
			$dashes.= PDFDraw::line($xc+$r*cos($a1), $yc+$r*sin($a1), $xc+$r*cos($a2), $yc+$r*sin($a2));
		}
		return $dashes;
	}

}			  // Static Library.  Path Construction Operators only
class PDFPaint{
	// Stroke and Fill Operators (use lowercase for "close first")
	public static function stroke(){return "S ";}
	public static function fill(){return "F ";}
	public static function both(){return "B ";}
	public static function shadefill($path, $name){
		return PDFGroup::group($path." W n /".$name." sh ");
	}

	// Styles and Transformations
	// (All colors and gray levels need to be numbers 0-1, and are rounded to 3 place)
	public static function setstrokewidth($w){
		return round($w, 2)." w ";
	}
	public static function setstrokecolor(){
	    $n = func_num_args();
		if ($n==1){
			return round(func_get_arg(0), 3)." G ";
		} elseif ($n==3){
			$rgb = func_get_args();
			return round($rgb[0], 3)." ".round($rgb[1], 3)." ".round($rgb[2], 3)." RG ";
		} elseif ($n==4){
			$cmyk = func_get_args();
			return round($cmyk[0], 3)." ".round($cmyk[1], 3)." ".round($cmyk[2], 3)." ".round($cmyk[3], 3)." K ";
		}
	}
	public static function setfillcolor(){
	    $n = func_num_args();
		if ($n==1){
			return round(func_get_arg(0), 3)." g ";
		} elseif ($n==3){
			$rgb = func_get_args();
			return round($rgb[0], 3)." ".round($rgb[1], 3)." ".round($rgb[2], 3)." rg ";
		} elseif ($n==4){
			$cmyk = func_get_args();
			return round($cmyk[0], 3)." ".round($cmyk[1], 3)." ".round($cmyk[2], 3)." ".round($cmyk[3], 3)." k ";
		}
	}
	public static function setdasharray($lengths, $offset){
		$array = array_shift($lengths);
		foreach ($lengths as $l){
			$array.= " ".round($l, 2);
		}
		return "[".$array."] ".round($offset, 2)." d ";
	}

	public static function strokegray($content, $graylevel, $width){
		return PDFPaint::setstrokecolor($graylevel).PDFPaint::setstrokewidth($width).$content.PDFPaint::stroke();
	}
	public static function fillgray($content, $graylevel){
		return PDFPaint::setfillcolor($graylevel).$content.PDFPaint::fill();

	}
	public static function bothgray($content, $fillgray, $strokegray, $strokewidth){
		return PDFPaint::setstrokecolor($strokegray).PDFPaint::setfillcolor($fillgray).PDFPaint::setstrokewidth($strokewidth).$content.PDFPaint::both();
	}

	// Shading Dictionaries and ancillary Objects
	public static function axialshadingresources($name, $x1,$y1,$x2,$y2, $samples){
		// Assumes RGB color space, i.e. samples in triplets.  Also assumes each sample is a byte
		$coords		= round($x1, 3)." ".round($y1, 3)." ".round($x2, 3)." ".round($y2, 3);
		$dict 		= "/ShadingType 2 /ColorSpace /DeviceRGB /Coords [".$coords."] /Extend [true true]";
		return [$name=>["axial", $dict, self::sampledfunction($samples), $samples]];
	}
	public static function radialshadingresources($name, $x0, $y0, $r0, $x1, $y1, $r1, $samples){
		// Assumes RGB color space, i.e. samples in triplets.  Also assumes each sample is a byte
		$coords		= round($x0, 3)." ".round($y0, 3)." ".round($r0, 3)." ".round($x1, 3)." ".round($y1, 3)." ".round($r1, 3);
		$dict 		= "/ShadingType 3 /ColorSpace /DeviceRGB /Coords [".$coords."] /Extend [true true]";
		return [$name=>["radial", $dict, self::sampledfunction($samples), $samples]];
	}
	public static function coonsshadingresources($name, $coords, $clist, $samples){
		// Sahding dictionary and color function for a single Coons Patch defined by "xlist", "ylist", and "clist", using a color interpolation function given by "samples"
		$xlist = $ylist = [];
		foreach ($coords as $coord){
			$xlist[] = $coord[0];
			$ylist[] = $coord[1];
		}

		// Content Stream
		$xmax		= max($xlist);
		$xmin		= min($xlist);
		$ymax		= max($ylist);
		$ymin		= min($ylist);
		$xrange		= $xmax-$xmin;
		$yrange		= $ymax-$ymin;
		$coordlist  = "";
		for($i=0; $i<count($xlist); $i++){
			$coordlist .= chr(round(255*($xlist[$i]-$xmin)/$xrange)).chr(round(255*($ylist[$i]-$ymin)/$yrange));
		}
		$patchdat = chr(0).$coordlist.chr(round(255*$clist[0])).chr(round(255*$clist[1])).chr(round(255*$clist[2])).chr(round(255*$clist[3]));

		// Dictionary
		$decode		= "/Decode [".round($xmin, 3)." ".round($xmax, 3)." ".round($ymin,3)." ".round($ymax,3)." 0 1]";
		$dict 		= "/ShadingType 6 /ColorSpace /DeviceRGB /BitsPerCoordinate 8 /BitsPerComponent 8 /BitsPerFlag 8 ".$decode;

		return [$name=>["coons", $dict, $patchdat, self::sampledfunction($samples), $samples]];
	}
	public static function sampledfunction($samples){
		// return PDF dictionary for a sampled function representing an RGB color profile, mapping a parametric variable in range [0,1] to three RGB values each in range [0,1]
		// Assumes a sample list in triplets (i.e. this is a color list in RGB), and each sample is a byte
		return "/FunctionType 0 /Domain [0 1] /Range [0 1 0 1 0 1] /Size [".(strlen($samples)/3)."] /BitsPerSample 8";
	} // returns a PDF RGB color profile function

}			 // Static Library.  Stroke and Fill operations for normal screen display and paper printing
class PDFGroup{
	// Grouping and Transformations
	public static function group($content){
		return "q ".$content."Q ";
	}
	public static function transformgroup($content, $dx, $dy, $tilt){
		$c = round(cos($tilt*M_PI/180), 4);
		$s = round(sin($tilt*M_PI/180), 4);
		return "q ".$c." ".$s." ".-$s." ".$c." ".round($dx, 2)." ".round($dy,2)." cm ".$content."Q ";
	}
	public static function setmatrix($a, $b, $c, $d, $dx, $dy){
		return round($a, 4)." ".round($b, 4)." ".round($c, 4)." ".round($d, 4)." ".round($dx, 2)." ".round($dy,2)." cm ";
	}
	public static function translate($dx, $dy){
		return PDFGroup::setmatrix(1, 0, 0, 1, $dx, $dy);
	}
	public static function rotate($tilt){
		$c = cos($tilt*M_PI/180);
		$s = sin($tilt*M_PI/180);
		return PDFGroup::setmatrix($c, $s, -$s, $c, 0, 0);
	}
	public static function translateandscale($dx, $dy, $sx, $sy){
		return PDFGroup::setmatrix($sx, 0, 0, $sy, $dx, $dy);
	}
	public static function optionalcontent($content, $nickname){
		return "/OC /".$nickname." BDC\n".$content."\nEMC\n";
	}
	public static function graphicsstate($statename, $contents){
		// This is needed for Opacity, since you can only invoke that by applying a "graphics state"....
		return "q /".$statename." gs ".$contents." Q ";
	}
}			 // Static Library.  Grouping and Transformations.  Transforms should generally be used only for page-positioning.
class PDFFile{
	public static function save_indevelopment($metadata, $pages, $resources, $minimize=true){
		$partlist 	 = [];

		// Minimization (deprecate?)
		$compress	= ($minimize) ? true : false;
		$eol		= ($minimize) ? "" : "\n";


		// Metadata
		$meta = "";
		foreach ($metadata as $name=>$value){
			$meta.="/".$name." ".$value;
		}
		$metadata		= PDFFile::metadata($author, $title, $subject, $keywords);

		// Pages
		$i = 5;
		$pagelist = "";
		foreach ($pages as $page){
			$partlist[$i] 	= PDFFile::page2($i, $page["size"]);
			$partlist[$i+1] = PDFFile::pagecontents($i+1, $page["contents"], $compress);
			$pagelist		.= $i." 0 R ";
			$i+=2;
		}

		// Resources -- Fonts
		$resourcelist = "";  $layerdat = "";
		if (array_key_exists("fonts", $resources)){
			$fontlist = "";
			foreach ($resources["fonts"] as $nickname=>$url){
				TTFFont::echopermissions($url); // Just to be on the safe side
				$objects 		= TTFFont::pdfobjects($i, $url);
				$partlist[$i] 	= $objects[0];	// Font Dictionary
				$partlist[$i+1] = $objects[1];	// Font Descriptor
				$partlist[$i+2]	= $objects[2];	// Widths Array
				$partlist[$i+3]	= $objects[3];	// TTF/OTF File Itself
				$fontlist		.= "/".$nickname." ".$i." 0 R ";
				$i+=4;
			}
			$resourcelist.= "/Font <<".$fontlist.">>  ";
		}

		// Resources -- XObjects (Images and Form XObjects)
		if (array_key_exists("images", $resources) || array_key_exists("formxobjects", $resources)){
			$list = "";
			// Images (Color JPEG only for now!!)
			if (array_key_exists("images", $resources)){
				foreach ($resources["images"] as $nickname=>$imdat){
					$partlist[$i] = PDFImage::resourceobject($i, $imdat);
					$list .= "/".$nickname." ".$i." 0 R ";
					$i++;
				}
			}
			// Form XObjects (reusable pieces of content stream)
			if (array_key_exists("formxobjects", $resources)){
				$formlist = "";
				foreach ($resources["formxobjects"] as $nickname=>$stream){
					$partlist[$i] = PDFFile::streamobject($i, "/Type /XObject /Subtype /Form /BBox ".$bbox." /Resources 3 0 R ", $stream);
					$list .= "/".$nickname." ".$i." 0 R ";
					$i++;
				}
			}
			$resourcelist.= "/XObject <<".$list.">>  ";
		}

		// Resources -- Shading Dictionaries, for Shading/Color Gradients
		// This is inefficient for the case where I want to re-use the same color profile function across several
		// shading dictionaries (e.g. for both a radial gradient and a Coons patch) (or for many shaded patches
		// on many different pages).  As is, I have  to include a separate function dictionary for each gradient....
		if (array_key_exists("gradients", $resources)){
			$gradlist = "";
			foreach ($resources["gradients"] as $nickname=>$graddat){
				if ($graddat[0]=="coons"){

					// Coons Patch
					$partlist[$i] 	= PDFFile::streamobject($i, "/Function ".($i+1)." 0 R ".$graddat[1], $graddat[2]);
					$partlist[$i+1] = PDFFile::streamobject($i+1, $graddat[3], $graddat[4]);
					$gradlist .= "/".$nickname." ".$i." 0 R ";
					$i+=2;

				} else {
					// Radial Gradient
					$partlist[$i] 	= PDFFile::object($i, "/Function ".($i+1)." 0 R ".$graddat[1]);
					$partlist[$i+1] = PDFFile::streamobject($i+1, $graddat[2], $graddat[3]);
					$gradlist .= "/".$nickname." ".$i." 0 R ";
					$i+=2;
				}
			}
			$resourcelist.= "/Shading <<".$gradlist.">>  ";
		}

		// Resources -- Optional Content Dictionary
		if (array_key_exists("layers", $resources)){
			$layerlist = "";
			$usage = "/Usage << /Export <</ExportState /OFF>> /Print <</PrintState /ON>> /View <</ViewState /ON>> >> ";
			foreach ($resources["layers"] as $nickname=>$displayname){
				$partlist[$i] 	= PDFFile::object($i, "/Type /OCG /Name (".$displayname.")");
				$layerlist .= "/".$nickname." ".$i." 0 R ";
				$layerdat .= " ".$i." 0 R";
				$i+=1;
			}
			$resourcelist.= "/Properties <<".$layerlist.">>  ";
			$layerdat = " /OCProperties <</OCGs [".$layerdat."] /D <</BaseState /ON>> >>";
			// Notes:  consider changing basestate to OFF, or making it selectable.
			// To NEST GROUPS (not in the content stream, but in the user interface presented by the application,
			// add "/Order [ nested arrays]" alongside BaseState inside the /D dictionary.  [There's also a radio
			// button paradigm, in which selecting one turns off others.  I don't want it now, but I may have an
			// idea in the future that could make good use of it...])

			// Example:
			// /Order [ [(Frog Anatomy) 1 0 R 2 0 R] [(Tree Anatomy) 3 0 R 4 0 R]],
			// where objects 1-4 are pre-existing OCG dictionaries containing the individual names...  The "Order"
			// tag is effectively a grouping tool...

			// Note:  If you nest the blocks in the content stream, the viewer should nest them in the display automatically????


		}

		// Preface and "Standard 4"
		$partlist[0] = "%PDF-1.7\n%âãÏó\n";
		$partlist[1] = PDFFile::object(1, $metadata);
		$partlist[2] = PDFFile::object(2, "/Type /Catalog /Pages 4 0 R".$layerdat);
		$partlist[3] = PDFFile::object(3, $resourcelist);
		$partlist[4] = PDFFile::object(4, "/Type /Pages /Kids [".$pagelist."] /Count ".count($pages));
		ksort($partlist);


		// xref table
		$ntot				= count($partlist);
		$xtable				= "xref\n0 ".$ntot."\n0000000000 65535 f \n";
		$counter 			= strlen($partlist[0]);
		for ($i=1; $i<$ntot; $i++){
			$xtable.= str_pad($counter, 10, "0", STR_PAD_LEFT)." 00000 n \n";
			$counter+= strlen($partlist[$i]);
		}
		$partlist[$ntot] 	= $xtable;
		$partlist[$ntot+1] 	= "trailer\n<</Info 1 0 R /Root 2 0 R /Size ".$ntot." >>\nstartxref\n".$counter."\n%%EOF\n";
		ksort($partlist);
		return implode("", $partlist);

	}
	public static function print($pagesize, $author, $title, $subject, $keywords, $pages, $resources){
		$bbox			= PDFFile::bbox($pagesize);
		$metadata		= PDFFile::metadata($author, $title, $subject, $keywords);
		$minimize		= true;
		if ($minimize){
			$compress 		= TRUE;
			$eol 			= "";
		} else {
			$compress 		= FALSE;
			$eol 			= "\n";
		}

		// Preface
		$partlist 		= [];
		// This shouldn't be treated as a "part".  Better to prepend it at same time as appending trailer...
		// No, I'm wrong.  This makes it easier to tablate xref positions, see below...
		$partlist[0] 	= "%PDF-1.7\n%âãÏó\n"; 

		// Pages
		$i = 5;
		$pagelist = "";
		foreach ($pages as $page){ // Would this still work if a single page is passed only as a single page, not as an array???

			$partlist[$i] 	= PDFFile::page($i, $bbox);
			$partlist[$i+1] = PDFFile::pagecontents($i+1, $page, $compress);
			$pagelist		.= $i." 0 R ";
			$i+=2;
		}

		// Resources -- Fonts
		$resourcelist = "";  $layerdat = "";
		if (array_key_exists("fonts", $resources)){
			$fontlist = "";
			foreach ($resources["fonts"] as $nickname=>$url){
				//TTFFont::echopermissions($url); // Just to be on the safe side (But DONT DO THIS ON LIVE SERVER!)
				$objects 		= TTFFont::pdfobjects($i, $url);
				$partlist[$i] 	= $objects[0];	// Font Dictionary
				$partlist[$i+1] = $objects[1];	// Font Descriptor
				$partlist[$i+2]	= $objects[2];	// Widths Array
				$partlist[$i+3]	= $objects[3];	// TTF/OTF File Itself
				$fontlist		.= "/".$nickname." ".$i." 0 R ";
				$i+=4;
			}
			$resourcelist.= "/Font <<".$fontlist.">>  ";
		}

		// Resources -- XObjects (Images and Form XObjects)
		if (array_key_exists("images", $resources) || array_key_exists("formxobjects", $resources)){
			$list = "";
			// Images (Color JPEG only for now!!)
			if (array_key_exists("images", $resources)){
				foreach ($resources["images"] as $nickname=>$imdat){
					$partlist[$i] = PDFImage::resourceobject($i, $imdat);
					$list .= "/".$nickname." ".$i." 0 R ";
					$i++;
				}
			}
			// Form XObjects (reusable pieces of content stream)
			if (array_key_exists("formxobjects", $resources)){
				$formlist = "";
				foreach ($resources["formxobjects"] as $nickname=>$stream){
					$partlist[$i] = PDFFile::streamobject($i, "/Type /XObject /Subtype /Form /BBox ".$bbox." /Resources 3 0 R ", $stream);
					$list .= "/".$nickname." ".$i." 0 R ";
					$i++;
				}
			}
			$resourcelist.= "/XObject <<".$list.">>  ";
		}

		// Resources -- Shading Dictionaries, for Shading/Color Gradients
		// This is inefficient for the case where I want to re-use the same color profile function across several
		// shading dictionaries (e.g. for both a radial gradient and a Coons patch) (or for many shaded patches
		// on many different pages).  As is, I have  to include a separate function dictionary for each gradient....
		if (array_key_exists("gradients", $resources)){
			$gradlist = "";
			foreach ($resources["gradients"] as $nickname=>$graddat){
				if ($graddat[0]=="coons"){

					// Coons Patch
					$partlist[$i] 	= PDFFile::streamobject($i, "/Function ".($i+1)." 0 R ".$graddat[1], $graddat[2]);
					$partlist[$i+1] = PDFFile::streamobject($i+1, $graddat[3], $graddat[4]);
					$gradlist .= "/".$nickname." ".$i." 0 R ";
					$i+=2;

				} else {
					// Radial Gradient
					$partlist[$i] 	= PDFFile::object($i, "/Function ".($i+1)." 0 R ".$graddat[1]);
					$partlist[$i+1] = PDFFile::streamobject($i+1, $graddat[2], $graddat[3]);
					$gradlist .= "/".$nickname." ".$i." 0 R ";
					$i+=2;
				}
			}
			$resourcelist.= "/Shading <<".$gradlist.">>  ";
		}

		// Resources -- Optional Content Dictionary
		if (array_key_exists("layers", $resources)){
			$namelist = "";
			$usage = "/Usage << /Export <</ExportState /OFF>> /Print <</PrintState /ON>> /View <</ViewState /ON>> >> ";
			foreach ($resources["layers"] as $nickname=>$displayname){
				$partlist[$i] 	= PDFFile::object($i, "/Name(".$displayname.")/Type/OCG");
				$namelist .= "/".$nickname." ".$i." 0 R";
				$layerdat .= $i." 0 R ";
				$i+=1;
			}
			$resourcelist.= "/Properties<<".$namelist.">>";
			//I'm not entirely sure, but I think the "/Order" key is necessary to tell the reader which
			// layer to display in the layer tool.  Without it, the file will validate, but the layer controls won't appear?
			// (Actually, it looks like some readers will assume a linear order if the key is missing...but Acrobat
			// Reader is not one of those...)
			$layerdat = "/OCProperties<</OCGs[".$layerdat."]/D<</BaseState/ON/Order[".$layerdat."]>>>>";
			// Notes:  consider changing basestate to OFF, or making it selectable.
			// To NEST GROUPS (not in the content stream, but in the user interface presented by the application,
			// add "/Order [ nested arrays]" alongside BaseState inside the /D dictionary.  [There's also a radio
			// button paradigm, in which selecting one turns off others.  I don't want it now, but I may have an
			// idea in the future that could make good use of it...])

			// Example:
			// /Order [ [(Frog Anatomy) 1 0 R 2 0 R] [(Tree Anatomy) 3 0 R 4 0 R]],
			// where objects 1-4 are pre-existing OCG dictionaries containing the individual names...  The "Order"
			// tag is effectively a grouping tool...

			// Note:  If you nest the blocks in the content stream, the viewer should nest them in the display automatically????


		}
		if (array_key_exists("extgstate", $resources)){
			$statelist = "";
			foreach ($resources["extgstate"] as $name=>$state){
				$statelist.= "/".$name." ".$state." ";
			}
			$resourcelist.= "/ExtGState <<".$statelist.">> ";
		}

		// "Standard 4"
		$partlist[1] = PDFFile::object(1, $metadata);
		$partlist[2] = PDFFile::object(2, "/Type/Catalog/Pages 4 0 R".$layerdat);
		$partlist[3] = PDFFile::object(3, $resourcelist);
		$partlist[4] = PDFFile::object(4, "/Type/Pages/Kids[".$pagelist."]/Count ".count($pages));
		ksort($partlist);


		// xref table
		$ntot				= count($partlist);
		$xtable				= "xref\n0 ".$ntot."\n0000000000 65535 f \n";
		$counter 			= strlen($partlist[0]);
		for ($i=1; $i<$ntot; $i++){
			$xtable.= str_pad($counter, 10, "0", STR_PAD_LEFT)." 00000 n \n";
			$counter+= strlen($partlist[$i]);
		}
		$partlist[$ntot] 	= $xtable;
		$partlist[$ntot+1] 	= "trailer\n<</Info 1 0 R/Root 2 0 R/Size ".$ntot.">>\nstartxref\n".$counter."\n%%EOF\n";
		ksort($partlist);
		return implode("", $partlist);
	}

	// ********* Helper functions.
	public static function currenttime(){
		$currentzone = date_default_timezone_get();
		date_default_timezone_set('UTC');
		$date 		= "(D:".date('YmdHi')."Z)";
		date_default_timezone_set($currentzone);
		return $date;
	}
	public static function bbox($pagesize){
		// Deprecate?
		return "[0 0 ".$pagesize[0]." ".$pagesize[1]."]";
	}
	public static function dictionary($dictionary){
		$stream = "";
		foreach ($dictionary as $key=>$value){
			$stream.= $key." ".$value." ";
		}
		return $stream;
	}
	public static function object($n, $dictionary){
		return $n." 0 obj\n<<".$dictionary.">>\nendobj\n";
	}
	public static function streamobject($n, $dictionary, $stream){
		return $n." 0 obj\n<<\n/Length ".strlen($stream)." ".$dictionary."\n>>\nstream\n".$stream."\nendstream\nendobj\n";
	}
	public static function mergeresources($resourcelist){
		$keys = ["images", "fonts", "gradients", "formxobjects"];
		$resources = [];
		foreach ($keys as $key){
			$value = [];
			foreach ($resourcelist as $resource){
				if (array_key_exists($key, $resource)){
					$value = array_merge($value, $resource[$key]);
				}
			}
			if (!empty($value)){
				$resources[$key] = $value;
			}
		}
		return $resources;
	}

	// ********* Format Specific Objects in the "Standard 4" Template Standard
	private static function metadata($author, $title, $subject, $keywords){
		return "/Language /English /Author (".$author.") /Title (".$title.") /Subject (".$subject.") /Keywords (".$keywords.") /CreationDate ".PDFFile::currenttime();
	} // After I deprecate PDFFile::pdf(), I should be able to deprecate this, too....
	private static function page($i, $bbox){
		return PDFFile::object($i, "/Type /Page /MediaBox ".$bbox." /Contents ".($i+1)." 0 R /Parent 4 0 R /Resources 3 0 R");
	}
	private static function page2($i, $size){
		$bbox = "[0 0 ".$size[0]." ".$size[1]."]";
		return PDFFile::object($i, "/Type /Page /MediaBox ".$bbox." /Contents ".($i+1)." 0 R /Parent 4 0 R /Resources 3 0 R");
	}
	private static function pagecontents($i, $contents, $compress=FALSE){
		if ($compress){
			$contents = gzcompress($contents);
			return PDFFile::streamobject($i, " /Filter /FlateDecode", $contents);
		} else {
			return PDFFile::streamobject($i, "", $contents);
		}
	}

}			  // Static Library.  Format PDF Document Elements and Build PDF Files
class PDFImage{
	public static function size($url){
		return getimagesize($url);
	}
	public static function resourceobject($i, $imagedata){
		$width		= $imagedata[0];
		$height		= $imagedata[1];
		$stream		= $imagedata[2];
		$d 			= "/Type /XObject /Subtype /Image /Length ".strlen($stream)." /Width ".$width." /Height ".$height;
		// The following will need to be adjusted depending on image type:  grayscale, compression, etc.  PDF Specification isn't very
		// convenient for embedding images from files in a general way.  Furthermore, apparently for PNG images, you have to extract the image data
		// and embed only that, leaving aside other data contained in the PNG file....event though you can embed JPEG files
		// bodily, EXIF data and all????
		// Ultimately, I make need to pass in "type" as a parameter, or use pnglib or some other image-processing library... Oy!
		$d .= " /Filter /DCTDecode /ColorSpace /DeviceRGB /BitsPerComponent 8";
		//$d .= " /Filter /FlateDecode /ColorSpace /DeviceRGB /BitsPerComponent 8";
		return PDFFile::streamobject($i, $d, $stream);
	}
	public static function draw($nickname, $w, $h, $x, $y){
		return "q ".round($w, 2)." 0 0 ".round($h, 2)." ".round($x, 2)." ".round($y, 2)." cm /".$nickname." Do Q ";
	}
	public static function drawclipped($nickname, $w, $h, $x, $y, $clippath){
		$transform = round($w, 2)." 0 0 ".round($h, 2)." ".round($x, 2)." ".round($y, 2)." cm ";
		$clip = $clippath." W n ";
		$draw = "/".$nickname." Do";
		return "q ".$clip.$transform.$draw." Q ";
	}
}			 // Static Library.  Image resource generation and invokation command (JPEG Only, for now)
class PDFText{
	// Cursor Positioning
	public static function placecursor($x, $y){
		return "1 0 0 1 ".round($x, 2)." ".round($y, 2)." Tm ";
	}
	public static function resetcursor($a, $b, $c, $d, $x, $y){
		return round($a, 4)." ".round($b, 4)." ".round($c, 4)." ".round($d, 4)." ".round($x, 2)." ".round($y, 2)." Tm ";
	}
	public static function shiftcursor($dx, $dy){
		return round($dx, 2)." ".round($dy, 2)." Td ";
	}

	// Rendering Mode and Printing
	public static function textmode($contents){
		return " BT ".$contents." ET ";
	}
	public static function setfont($nickname, $fontsize){
		return "/".$nickname." ".$fontsize." Tf ";
	}
	public static function expand($expansionfactor){
		return round($expansionfactor*100,2)." Tz ";
	}
	public static function render($mode){
		if ($mode=="fill"){
			return "0 Tr ";
		} elseif ($mode=="stroke"){
			return "1 Tr ";
		} elseif ($mode=="both"){
			return "2 Tr ";
		} else {
			exit("I don't recognize render mode!");
		}
	}
	public static function print($text){
		return "(".$text.") Tj ";
	}
}		// Elementary PDF Text Mode Commands.

// Resources
class ImageSphere{
	private $imagedata, $width, $height;

	// ***********  INPUT:  Load the Requested Raster Image Data
	public function __construct($sourcefile){
		$sourceimage 		= imagecreatefromstring(file_get_contents($sourcefile)); // This auto-detects the file type.
		$this->imagedata 	= $sourceimage;
		$this->width 		= imagesx($sourceimage);
		$this->height 		= imagesy($sourceimage);
	}

	// ***********  OUTPUT:  Return the (interpolated) color value at the requested lat and long
	public function getcolornearest($lat, $lon){
		// Given a point on the unit sphere, interpolate color

		// Determine Pixel Coordinates in Source Image
		// (Remember GD places origin at top.  y measures distance from top....)
		$y		= (0.5 - $lat/M_PI)*$this->height;
		$x		= (0.5 + $lon/2/M_PI)*$this->width;
		//$x		= 0.5+atan2($xyz[2], $xyz[1])/2/M_PI; while($x>1){$x--;} while ($x<0){$x++;} $x*=$this->width;

		// Globe source imagery sometimes has compression artifacts around the edges.  This can become significant for smaller images.
		// If you can't find large source images, you might consider avoiding the leftmost and/or rightmost pixels, by adjusting the mins and maxes here...
		$i				= max(0, min($this->width-1, $x));
		$j				= max(0, min($this->height-1, $y)); // remember GD places origin at the top

		return imagecolorat($this->imagedata, intval($i), intval($j));	// Return the truecolor identifier "index" of the color at this pixel
	}		 // Nearest neighbor Interpolation
	public function getcolorbilinear($lat, $long){
		// Indices of the pixels surrounding the given point.  Remember GD places origin at top left
		list($x, $y)	= $this->pixel($lat, $long);
		$ileft 			= floor($x-0.5);
		//if ($ileft<1) {$ileft=1;}		// Uncomment this line if the leftmost pixel columm of the source image is defective
		$iright			= $ileft + 1;
		//if ($iright>$this->width-1) {$iright=$this->width-1; $ileft=$iright-1;}		// Uncomment this line if the rightmost pixel columm of the source image is defective
		$jtop	 		= floor($y-0.5);
		$jbottom		= $jtop + 1;
		$xu		 		= (int) ($x-$ileft)*255;

		// If the point is along the "date line", i.e. the "seam", i.e. the left edge or the right edge	....
		if ($ileft==-1 || $iright==$this->width){
			// Top Corners
			if ($jtop==-1){
				$colorleft 			= imagecolorat($this->imagedata, $this->width-1, 0);
				$colorright			= imagecolorat($this->imagedata, 0, 0);
				$interpolatedcolor 	= $this->interpolatecolorlinear($xu, $colorleft, $colorright);
			}
			// Bottom Corners
			elseif ($jbottom==$this->height){
				$colorleft 			= imagecolorat($this->imagedata, $this->width-1, $this->height-1);
				$colorright			= imagecolorat($this->imagedata, 0, $this->height-1);
				$interpolatedcolor 	= $this->interpolatecolorlinear($xu, $colorleft, $colorright);
			}
			// Seam
			else {
				$yu = (int) ($y-$jtop)*255;
				$colortopleft 		= imagecolorat($this->imagedata, $this->width-1, $jtop);
				$colortopright 		= imagecolorat($this->imagedata, 0, $jtop);
				$colorbottomleft 	= imagecolorat($this->imagedata, $this->width-1, $jbottom);
				$colorbottomright 	= imagecolorat($this->imagedata, 0, $jbottom);
				$interpolatedcolor = $this->interpolatecolorbilinear($xu, $yu, $colortopleft, $colortopright, $colorbottomleft, $colorbottomright);
			}
		}
		// If the point is along the top or bottom edges, i.e. at the "poles"
		elseif ($jtop == -1){
			$colorleft 			= imagecolorat($this->imagedata, $ileft, 0);
			$colorright			= imagecolorat($this->imagedata, $iright, 0);
			$interpolatedcolor 	= $this->interpolatecolorlinear($xu, $colorleft, $colorright);
		} elseif ($jbottom == $this->height){
			$colorleft 			= imagecolorat($this->imagedata, $ileft, $this->height-1);
			$colorright			= imagecolorat($this->imagedata, $iright, $this->height-1);
			$interpolatedcolor 	= $this->interpolatecolorlinear($xu, $colorleft, $colorright);
		}
		// Normal Interior Case
		else {
			$yu = (int) ($y-$jtop)*255;
			$colortopleft 		= imagecolorat($this->imagedata, $ileft, $jtop);
			$colortopright 		= imagecolorat($this->imagedata, $iright, $jtop);
			$colorbottomleft 	= imagecolorat($this->imagedata, $ileft, $jbottom);
			$colorbottomright 	= imagecolorat($this->imagedata, $iright, $jbottom);
			$interpolatedcolor	= $this->interpolatecolorbilinear($xu, $yu, $colortopleft, $colortopright, $colorbottomleft, $colorbottomright);

		}

		return $interpolatedcolor;

	}		// Bilinear interpolation
	public function brighten($color, $scale=4){
		$rgb = self::rgb($color);
		$r = min(round($rgb[0]*$scale), 255);
		$g = min(round($rgb[1]*$scale), 255);
		$b = min(round($rgb[2]*$scale), 255);
		return self::hex($r, $g, $b);
	}	 // Linearly scale all RGB values, up to their maximum values
	public function rgb($hexcolor){
		return [ ($hexcolor >> 16) & 0xFF, ($hexcolor >> 8) & 0xFF, $hexcolor & 0xFF ];
	}				 // Convert hex number to three RGB values
	public function hex($r, $g, $b){
		return $r << 16 | $g << 8 | $b;
	}				// Convert three RGB values to hex number


	// ***********  PRIVATE HELPER FUNCTIONS
	private function interpolatecolorlinear($x, $color0, $color1){
		// x is the "fractional" distance from color0 to color1
		$xi				= 255-$x;
		$alpha			= ((($color0 & 0x7F000000)>>24)*$xi + (($color1 & 0x7F000000)>>24)*$x) >>8;
		$red			= ((($color0 & 0x00FF0000)>>16)*$xi + (($color1 & 0x00FF0000)>>16)*$x) >>8;
		$green			= ((($color0 & 0x0000FF00)>> 8)*$xi + (($color1 & 0x0000FF00)>> 8)*$x) >>8;
		$blue			= ((($color0 & 0x000000FF)    )*$xi + (($color1 & 0x000000FF)    )*$x) >>8;

		return $alpha<<24 | $red<<16 | $green<< 8 | $blue;
	}
	private function interpolatecolorbilinear($x, $y, $ctl, $ctr, $cbl, $cbr){
		// x is the proportional distance from left to right
		// y is the proportional distance from top to bottom
		$xi				= 255-$x;
		$yi				= 255-$y;
		$alpha			= ((($ctl & 0x7F000000)>>24)*$xi*$yi + (($ctr & 0x7F000000)>>24)*$x*$yi + (($cbl & 0x7F000000)>>24)*$xi*$y + (($cbr & 0x7F000000)>>24)*$x*$y) >>16;
		$red			= ((($ctl & 0x00FF0000)>>16)*$xi*$yi + (($ctr & 0x00FF0000)>>16)*$x*$yi + (($cbl & 0x00FF0000)>>16)*$xi*$y + (($cbr & 0x00FF0000)>>16)*$x*$y) >>16;
		$green			= ((($ctl & 0x0000FF00)>> 8)*$xi*$yi + (($ctr & 0x0000FF00)>> 8)*$x*$yi + (($cbl & 0x0000FF00)>> 8)*$xi*$y + (($cbr & 0x0000FF00)>> 8)*$x*$y) >>16;
		$blue			= ((($ctl & 0x000000FF)    )*$xi*$yi + (($ctr & 0x000000FF)    )*$x*$yi + (($cbl & 0x000000FF)    )*$xi*$y + (($cbr & 0x000000FF)    )*$x*$y) >>16;
		return $alpha<<24 | $red<<16 | $green<< 8 | $blue;
	}
	private function pixel($lat, $long){
		// Remember GD places origin at top.  y measures distance from top....
		$lat		= max(-90, min(90, $lat));
		$y			= (90 - $lat)/180*$this->height;
		//$x 			= fmod($long + 180, 360)/360*$this->width;
		$x			= 0.5+$long/360; while($x>1){$x--;} while ($x<0){$x++;} $x*=$this->width;

		return [$x, $y];
	}			// Input conversion and checking
}
class QuicksandPDF{
	// URL and Reserved PDF Nickname
	const url 			= fontroot."Quicksand-Regular-ascii.ttf";
	const nick			= "fquick";
	const pdfresource	= [self::nick=>self::url];

	// Font Metrics
	const ulinepos		= -75;
	const ulinethick	= 50;
	const unitsperem	= 1000;
	const firstchar		= 0;
	const lastchar		= 255;
	const ascent		= 923;
	const descent		= -205;
	const linegap		= 90;
	const capheight		= 923;

	// Widths Array (ASCII characters, indices 32-127)
	const widths = [300,252,410,700,632,824,696,230,430,430,430,620,230,408,230,422,710,335,590,610,664,605,642,587,630,642,240,240,620,620,620,534,980,646,594,771,719,593,605,814,709,305,594,715,563,844,771,850,583,844,625,667,648,814,750,1102,722,604,667,430,448,430,500,600,500,619,660,571,660,609,362,660,613,281,249,560,249,951,613,625,660,660,439,492,400,613,582,861,570,588,554,480,450,480,460];

	// Misc Data
	const DEG2RAD		= M_PI/180;


	// ************************** Single Labels.  Each label emitted within its own text block
	public static function labelxy($text, $fs, $x0, $y0, $anchor, $rot, $expansion=1){
		// Gather necessary information
		$length		= self::strlen($text)*$fs*$expansion; // in em
		$crot		= cos($rot*self::DEG2RAD);
		$srot		= sin($rot*self::DEG2RAD);

		// Calculate the location of the lower left corner
		$dx = $dy = 0;
		if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
		if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
		if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fs;}
		$x0 += $crot*$dx - $srot*$dy;
		$y0 += $srot*$dx + $crot*$dy;

		return self::textblock($fs, self::print($text, $x0, $y0, $rot, $expansion));
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle
	public static function labelfromto($text, $x1, $y1, $x2, $y2, $vanchor="b"){
		// Print text along the line from (x1, y1) to (x2, y2), font size adjusted to fill the length of the line

		// Length of the string in font units
		$len	= 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}

		// Layout of the Baseline
		$dx		= $x2-$x1;
		$dy		= $y2-$y1;
		$lem	= $len/self::unitsperem;  // Gives length of string in units of "em"
		$lphys	= sqrt($dx*$dx+$dy*$dy);
		$fontsize 	= round($lphys/$lem, 3);
		$c			= $dx/$lphys;
		$s			= $dy/$lphys;

		// Shift text to desired baseline
		//if (strpos($anchor, "m")!==FALSE){$voffset = -self::xheight/self::unitsperem*$fs;}
		//if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		if ($vanchor=="m"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		if ($vanchor=="t"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		return self::textblock($fontsize, PDFText::resetcursor($c, $s, -$s, $c, $x1, $y1).PDFText::print($text));
	}
	public static function bezierarc($text, $fs, $coords, $anchor, $expansion=1){
		// Place text along a single Bezier Segment, variously aligned....

		$n 			= strlen($text);
		$chars 		= str_split($text);
		$coefs 		= self::polycoefs($coords);
		$voffset 	= 0;
		if (strpos($anchor, "m")!==FALSE){$voffset = -(self::ascent+self::descent)/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}

		$contents = "";
		if ($anchor=="fit"){
			// ***** Space the letters evenly across the entire bezier section
			for ($i=0; $i<$n; $i++){
				$hw 					= self::widths(ord($chars[$i]))*$fs/self::unitsperem/2;
				$t 						= (0.5+$i)/$n;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
				$theta					= atan2($dy,$dx);
				$c 						= cos($theta);
				$s 						= sin($theta);
				$dx						= -$c*$hw - $s*$voffset;
				$dy						= -$s*$hw + $c*$voffset;
				$contents 		.=  self::print($chars[$i], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
			}
		} else {
			// ***** Space the letters proportionally, aligned left, right, or center to the bezier section

			// Tabulate glyph widths, in page units, including a placeholder of zero width at each end
			$widths = $xlist = $ylist = $theta = [];
			$widths[] = 0;
			foreach (str_split($text) as $letter){
				$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
			}
			$widths[] = 0;

			// ***** Align and Distribute Glyphs along the Curve
			if (strpos($anchor, "c")!==FALSE){
				// Centered  (For simplicity, just use "dsdt" at center for entire string)
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0.5);
				$dsdt = sqrt($dx*$dx + $dy*$dy)/$expansion;
				$total = array_sum($widths);
				$t = 0.5 - $total/2/$dsdt;
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/$dsdt;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}

			} elseif (strpos($anchor, "r")!==FALSE){
				// Right-Aligned
				$t = 1;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 1);
				for ($i=$n-1; $i>=0; $i--){
					$t			-= ($widths[$i+2]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[$i]	= $x;
					$ylist[$i]	= $y;
					$theta[$i] 	= atan2($dy,$dx);
				}

			} else {
				// Left-Aligned (default)
				$t		= 0;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0);
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}
			}

			// Print Glyphs
			for ($i=0; $i<$n; $i++){
				$hw 	= $widths[$i+1]/2;
				$c 		= cos($theta[$i]);
				$s 		= sin($theta[$i]);
				$dx		= -$c*$hw - $s*$voffset;
				$dy		= -$s*$hw + $c*$voffset;
				$contents .=  self::print($chars[$i], $xlist[$i]+$dx, $ylist[$i]+$dy, $theta[$i]/self::DEG2RAD);
			}
		}
		return self::textblock($fs, $contents);
	}				  // TEXT ARC -- Fit along a single Bezier section.  Input four coordinate pairs
	public static function beziernode($text, $fs, $coords, $anchor, $expansion=1){
		// Given an array of 7 nodes in "coords", representing two adjacent segments of a bezier spline, centers the string at the central node.
		// (For simplicity, just uses "dsdt" at node for entire string)

		$n 							= strlen($text);
		$chars 						= str_split($text);
		$voffset 					= 0;
		$coefs1						= self::polycoefs(array_slice($coords, 0, 4));
		$coefs2						= self::polycoefs(array_slice($coords, 3, 4));
		if (strpos($anchor, "m")!==FALSE){$voffset = -self::capheight/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		list($x, $dx1, $y, $dy1) 	= self::polyval($coefs1, 1);
		list($x, $dx2, $y, $dy2) 	= self::polyval($coefs2, 0);
		$dsdt						= (sqrt($dx1*$dx1+$dy1*$dy1) + sqrt($dx2*$dx2+$dy2*$dy2)) /2/$expansion;

		// Tabulate glyph widths, in page units
		$widths = []; $widths[] = 0;
		foreach (str_split($text) as $letter){
			$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
		}


		// Print Glyphs
		$t = 1 - array_sum($widths)/2/$dsdt;
		$contents = "";
		for ($i=1; $i<=$n; $i++){
			$t		+= ($widths[$i]+$widths[$i-1])/2/$dsdt;
			if ($t<1){
				list($x, $dx, $y, $dy) = self::polyval($coefs1, $t);
			} else {
				list($x, $dx, $y, $dy) = self::polyval($coefs2, $t-1);
			}
			$theta 	= atan2($dy,$dx);
			$c 		= cos($theta);
			$s 		= sin($theta);
			$hw 	= $widths[$i]/2;
			$dx		= -$c*$hw - $s*$voffset;
			$dy		= -$s*$hw + $c*$voffset;
			$contents .=  self::print($chars[$i-1], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
		}
		return self::textblock($fs, $contents);

	}				 // TEXT ARC -- Anchored to a node between two Bezier sections

	public static function arcfromto($text, $fs, $r, $a1, $a2, $anchor, $spacing="mono"){
		// Space out glyphs along a circular arc of radius $r, with centers spaced evenly and boudaries inside $a1 to $a2,
		// oriented so that the text reads from a1-to-a2.  Angles CCW from right.  Anchor can be "b"ottom, "m"iddle, or "t"op.
		// Set spacing="mono" to use equal spacing between glyphs -- better for wide spacings.  Otherwise glyph spacing is proportional.

		// Gather preliminary information
		$total 		= self::strlen($text);
		$glyphs		= str_split($text);
		$n			= count($glyphs);
		$awidth		= ($a2-$a1)/$n; 			// angular width.  degrees per glyph.  used for equal spacing
		$ascale		= ($a2-$a1)/$total; 		// angular scale.  degrees per inch (or whatever units $fs is in).  used for proportional spacing
		$vscale 	= $fs/self::unitsperem; 	// vertical scale. inches per font unit.  used for vertical offsets

		// Calculate Array of Glyph Midline Angles
		$centers[0] = ($spacing=="mono") ? $a1 + $awidth/2 : $a1 + self::widths(ord($glyphs[0]))*$ascale/self::unitsperem/2;
		$widths[0]	= self::widths(ord($glyphs[0]));
		for ($i=1; $i<$n; $i++){
			$d = (self::widths(ord($glyphs[$i-1])) + self::widths(ord($glyphs[$i])))/2;
			$centers[$i] = ($spacing=="mono") ? $centers[$i-1] + $awidth : $centers[$i-1] + $d*$ascale/self::unitsperem;
			$widths[$i]	= self::widths(ord($glyphs[$i]));

		}

		// If text goes ccw, might need to push baseline outward, if CW, might need to pull baseline inward, depending on desired vertical anchor position
		// Bug:  if BOTH "m" and "t" are present, this will result in offsetting by both amounts...but you can blame that on the input
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$dr = self::capheight*$vscale/2;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}
		if (strpos($anchor, "t")!==FALSE){
			$dr = self::ascent*$vscale;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}

		// Emit glyphs.  For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$text = "";
		for ($i=0; $i<$n; $i++){
			$c		= cos($centers[$i]*self::DEG2RAD);
			$s		= sin($centers[$i]*self::DEG2RAD);
			$x 		= ($awidth>0) ? $rglyph*$c + $widths[$i]/2*$s*$vscale : $rglyph*$c - $widths[$i]/2*$s*$vscale;
			$y 		= ($awidth>0) ? $rglyph*$s - $widths[$i]/2*$c*$vscale : $rglyph*$s + $widths[$i]/2*$c*$vscale;
			$rot	= ($awidth>0) ? $centers[$i] + 90 : $centers[$i] - 90;
			$text .=  self::print($glyphs[$i], $x, $y, $rot, 1);
		}
		return self::textblock($fs, $text);

	}	 	// TEXT ARC -- Circular, centered at origin, fit between two angles
	public static function arcat($text, $fs, $r, $a0, $sense, $anchor, $expansion=1){
		$total 		= 0;
		$glyphs		= [];
		$widths		= [];
		$angles		= [];

		// Tabulate Array of individual linear glyph widths, and total width
		foreach (str_split($text) as $letter){
			$total 		+= self::widths(ord($letter))*$expansion;
			$widths[] 	= self::widths(ord($letter))*$expansion;
			$glyphs[]	= $letter;
		}
		$span			= $total*$fs/self::unitsperem/$r/self::DEG2RAD;// in degrees
		$scale 			= $span/$total;
		$vscale			= $fs/self::unitsperem;

		// Calculate Array of Glyph Midline Angles
		$sign 			= ($sense=="ccw") ? 1 : -1;
		$centerangle[0] = ($sense=="ccw") ? $a0 + $scale*$widths[0]/2 : $a0 - $scale*$widths[0]/2;
		if (strpos($anchor, "c")!==FALSE) {	$centerangle[0] -= $sign*$span/2;	} // This should be made the default.
		if (strpos($anchor, "r")!==FALSE) {	$centerangle[0] -= $sign*$span;		}
		for ($i=1; $i<count($glyphs); $i++){
			$centerangle[$i] = $centerangle[$i-1] + $sign*($widths[$i-1]+$widths[$i])/2*$scale;
		}

		// For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::capheight*$vscale/2 : -self::capheight*$vscale/2;
		}
		if (strpos($anchor, "t")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::ascent*$vscale : -self::ascent*$vscale;
		}
		$printedtext = "";
		for ($i=0; $i<count($glyphs); $i++){
			$c = cos($centerangle[$i]*self::DEG2RAD);
			$s = sin($centerangle[$i]*self::DEG2RAD);
			if ($sense=="cw"){
				$x 	= $rglyph*$c - $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s + $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]-90, $expansion);
			} else {
				$x 	= $rglyph*$c + $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s - $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]+90, $expansion);
			}
		}
		return self::textblock($fs, $printedtext);
	}			// TEXT ARC -- Circular, arbitrary center, anchored at a given angle

	// ************************** Label batches, multiple text with same font size, all in one text block
	public static function labelsxy($fontsize, $labels){
		$contents = "";
		foreach ($labels as $labeldat){
			// Gather necessary information
			list($text, $x0, $y0, $anchor, $rot, $expansion) = $labeldat;
			$length		= self::strlen($string)*$expansion;
			$crot		= cos($rot*self::DEG2RAD);
			$srot		= sin($rot*self::DEG2RAD);

			// Calculate the location of the lower left corner
			$dx = $dy = 0;
			if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
			if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
			if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fontsize;}
			if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fontsize;}
			$x0 += $crot*$dx - $srot*$dy;
			$y0 += $srot*$dx + $crot*$dy;

			$contents.=self::print($string, $x0, $y0, $rot, $expansion);

		}
		return self::textblock($fontsize, $contents);
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle




	// ************
	private static function textblock($fontsize, $contents){
		return PDFText::textmode(PDFText::setfont(self::nick, $fontsize).$contents);
	}
	private static function type($text, $fs, $x, $y){
		if (is_array($text)){
			$labels = "";
			foreach ($text as $label){
				$labels.= PDFText::shiftcursor($x, $y).PDFText::print($label);
			}

		} else {
			$labels = PDFText::shiftcursor($x, $y).PDFText::print($text);
		}
		return PDFText::textmode(PDFText::setfont(self::nick, $fs).$labels);
	}
	private static function print($string, $x0, $y0, $rot, $expansion=1){
		// I could significantly compact the content stream if rot=0 and/or expansion=1....
		$c 			= cos($rot*self::DEG2RAD);
		$s 			= sin($rot*self::DEG2RAD);
		$expand 	= ($expansion==1) ? "" : PDFText::expand($expansion);
		return PDFText::resetcursor($c, $s, -$s, $c, $x0, $y0).$expand.PDFText::print($string);
	}						// FOUNDATION -- basic printing, used by all other routines...
	private static function strlen($text){
		$len = 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}
		return $len/self::unitsperem;
	}						  // Width of a string printed linearly and normally
	private static function widths($i){
		if ($i>31 && $i<127){
			// ASCII characters
			return self::widths[$i-32];
		} elseif ($i==0 || $i==8 || $i==29){
			return 0;
		} elseif ($i<0 || $i>255){
			return nul;
		} else {
			return 1000;
		}
	}
	private static function polycoefs($coords){
		$ax = $coords[0][0];
		$bx = 3*($coords[1][0]-$coords[0][0]);
		$cx = 3*($coords[0][0] - 2*$coords[1][0] + $coords[2][0]);
		$dx = (-$coords[0][0] + 3*$coords[1][0] - 3*$coords[2][0] + $coords[3][0]);

		$ay = $coords[0][1];
		$by = 3*($coords[1][1]-$coords[0][1]);
		$cy = 3*($coords[0][1] - 2*$coords[1][1] + $coords[2][1]);
		$dy = (-$coords[0][1] + 3*$coords[1][1] - 3*$coords[2][1] + $coords[3][1]);

		return [[$ax, $bx, $cx, $dx], [$ay, $by, $cy, $dy]];
	}					 // used by bezierarc and beziernode
	private static function polyval($coefs, $t){
		$x 		= $coefs[0][0] + ($coefs[0][1] + ($coefs[0][2] + $coefs[0][3]*$t)*$t)*$t;
		$dx 	= $coefs[0][1] + (2*$coefs[0][2] + 3*$coefs[0][3]*$t)*$t;
		$y 		= $coefs[1][0] + ($coefs[1][1] + ($coefs[1][2] + $coefs[1][3]*$t)*$t)*$t;
		$dy 	= $coefs[1][1] + (2*$coefs[1][2] + 3*$coefs[1][3]*$t)*$t;
		return [$x, $dx, $y, $dy];
	}					// used by bezierarc and beziernode}
}
class TexGyrePDF{
	// URL and reserved PDF nickname
	const url 			= fontroot."TeXGyreTermes-Regular.ttf";
	const nick			= "ftexgyre";
	const pdfresource	= [self::nick=>self::url];

	// Font Metrics
	const ulinepos		= -150;
	const ulinethick	= 50;
	const unitsperem	= 1000;
	const firstchar		= 0;
	const lastchar		= 255;
	const ascent		= 783;
	const descent		= -217;
	const linegap		= 90;	// I can't figure out what it's supposed to be.  I just set it equal to Quicksand
	const capheight		= 655;	// An estimation based on the height of "B".

	// Widths Array (ASCII characters, indices 32-127)
	const widths = [250,333,408,500,500,833,778,180,333,333,500,564,250,333,250,278,500,500,500,500,500,500,500,500,500,500,278,278,564,564,564,444,921,722,667,667,722,611,556,722,722,333,389,722,611,889,722,722,556,722,667,556,611,722,722,944,722,722,611,333,278,333,469,500,333,444,500,444,500,444,333,500,500,278,278,500,278,778,500,500,500,500,333,389,278,500,500,722,500,500,444,480,400,480,541,0];

	// Misc Data
	const DEG2RAD		= M_PI/180;


	// ************************** Single Labels.  Each label emitted within its own text block
	public static function labelxy($text, $fs, $x0, $y0, $anchor, $rot, $expansion=1){
		// Gather necessary information
		$length		= self::strlen($text)*$fs*$expansion; // in em
		$crot		= cos($rot*self::DEG2RAD);
		$srot		= sin($rot*self::DEG2RAD);

		// Calculate the location of the lower left corner
		$dx = $dy = 0;
		if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
		if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
		if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fs;}
		$x0 += $crot*$dx - $srot*$dy;
		$y0 += $srot*$dx + $crot*$dy;

		return self::textblock($fs, self::print($text, $x0, $y0, $rot, $expansion));
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle
	public static function labelfromto($text, $x1, $y1, $x2, $y2, $vanchor="b"){
		// Print text along the line from (x1, y1) to (x2, y2), font size adjusted to fill the length of the line

		// Length of the string in font units
		$len	= 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}

		// Layout of the Baseline
		$dx		= $x2-$x1;
		$dy		= $y2-$y1;
		$lem	= $len/self::unitsperem;  // Gives length of string in units of "em"
		$lphys	= sqrt($dx*$dx+$dy*$dy);
		$fontsize 	= round($lphys/$lem, 3);
		$c			= $dx/$lphys;
		$s			= $dy/$lphys;

		// Shift text to desired baseline
		//if (strpos($anchor, "m")!==FALSE){$voffset = -self::xheight/self::unitsperem*$fs;}
		//if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		if ($vanchor=="m"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		if ($vanchor=="t"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		return self::textblock($fontsize, PDFText::resetcursor($c, $s, -$s, $c, $x1, $y1).PDFText::print($text));
	}
	public static function bezierarc($text, $fs, $coords, $anchor, $expansion=1){
		// Place text along a single Bezier Segment, variously aligned....

		$n 			= strlen($text);
		$chars 		= str_split($text);
		$coefs 		= self::polycoefs($coords);
		$voffset 	= 0;
		if (strpos($anchor, "m")!==FALSE){$voffset = -(self::ascent+self::descent)/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}

		$contents = "";
		if ($anchor=="fit"){
			// ***** Space the letters evenly across the entire bezier section
			for ($i=0; $i<$n; $i++){
				$hw 					= self::widths(ord($chars[$i]))*$fs/self::unitsperem/2;
				$t 						= (0.5+$i)/$n;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
				$theta					= atan2($dy,$dx);
				$c 						= cos($theta);
				$s 						= sin($theta);
				$dx						= -$c*$hw - $s*$voffset;
				$dy						= -$s*$hw + $c*$voffset;
				$contents 		.=  self::print($chars[$i], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
			}
		} else {
			// ***** Space the letters proportionally, aligned left, right, or center to the bezier section

			// Tabulate glyph widths, in page units, including a placeholder of zero width at each end
			$widths = $xlist = $ylist = $theta = [];
			$widths[] = 0;
			foreach (str_split($text) as $letter){
				$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
			}
			$widths[] = 0;

			// ***** Align and Distribute Glyphs along the Curve
			if (strpos($anchor, "c")!==FALSE){
				// Centered  (For simplicity, just use "dsdt" at center for entire string)
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0.5);
				$dsdt = sqrt($dx*$dx + $dy*$dy)/$expansion;
				$total = array_sum($widths);
				$t = 0.5 - $total/2/$dsdt;
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/$dsdt;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}

			} elseif (strpos($anchor, "r")!==FALSE){
				// Right-Aligned
				$t = 1;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 1);
				for ($i=$n-1; $i>=0; $i--){
					$t			-= ($widths[$i+2]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[$i]	= $x;
					$ylist[$i]	= $y;
					$theta[$i] 	= atan2($dy,$dx);
				}

			} else {
				// Left-Aligned (default)
				$t		= 0;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0);
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}
			}

			// Print Glyphs
			for ($i=0; $i<$n; $i++){
				$hw 	= $widths[$i+1]/2;
				$c 		= cos($theta[$i]);
				$s 		= sin($theta[$i]);
				$dx		= -$c*$hw - $s*$voffset;
				$dy		= -$s*$hw + $c*$voffset;
				$contents .=  self::print($chars[$i], $xlist[$i]+$dx, $ylist[$i]+$dy, $theta[$i]/self::DEG2RAD);
			}
		}
		return self::textblock($fs, $contents);
	}				  // TEXT ARC -- Fit along a single Bezier section.  Input four coordinate pairs
	public static function beziernode($text, $fs, $coords, $anchor, $expansion=1){
		// Given an array of 7 nodes in "coords", representing two adjacent segments of a bezier spline, centers the string at the central node.
		// (For simplicity, just uses "dsdt" at node for entire string)

		$n 							= strlen($text);
		$chars 						= str_split($text);
		$voffset 					= 0;
		$coefs1						= self::polycoefs(array_slice($coords, 0, 4));
		$coefs2						= self::polycoefs(array_slice($coords, 3, 4));
		if (strpos($anchor, "m")!==FALSE){$voffset = -self::xheight/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		list($x, $dx1, $y, $dy1) 	= self::polyval($coefs1, 1);
		list($x, $dx2, $y, $dy2) 	= self::polyval($coefs2, 0);
		$dsdt						= (sqrt($dx1*$dx1+$dy1*$dy1) + sqrt($dx2*$dx2+$dy2*$dy2)) /2/$expansion;

		// Tabulate glyph widths, in page units
		$widths = []; $widths[] = 0;
		foreach (str_split($string) as $letter){
			$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
		}


		// Print Glyphs
		$t = 1 - array_sum($widths)/2/$dsdt;
		$contents = "";
		for ($i=1; $i<=$n; $i++){
			$t		+= ($widths[$i]+$widths[$i-1])/2/$dsdt;
			if ($t<1){
				list($x, $dx, $y, $dy) = self::polyval($coefs1, $t);
			} else {
				list($x, $dx, $y, $dy) = self::polyval($coefs2, $t-1);
			}
			$theta 	= atan2($dy,$dx);
			$c 		= cos($theta);
			$s 		= sin($theta);
			$hw 	= $widths[$i]/2;
			$dx		= -$c*$hw - $s*$voffset;
			$dy		= -$s*$hw + $c*$voffset;
			$contents .=  self::print($chars[$i-1], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
		}
		return self::textblock($fs, $contents);

	}				 // TEXT ARC -- Anchored to a node between two Bezier sections
	public static function arcfromto($text, $fs, $r, $a1, $a2, $anchor, $spacing="mono"){
		// Space out glyphs along a circular arc of radius $r, with centers spaced evenly and boudaries inside $a1 to $a2,
		// oriented so that the text reads from a1-to-a2.  Angles CCW from right.  Anchor can be "b"ottom, "m"iddle, or "t"op.
		// Set spacing="even" to use equal spacing between glyphs -- better for wide spacings.  Otherwise glyph spacing is proportional.


		// Gather preliminary information
		$total 		= self::strlen($text);
		$glyphs		= str_split($text);
		$n			= count($glyphs);
		$awidth		= ($a2-$a1)/$n; 			// angular width.  degrees per glyph.  used for equal spacing
		$ascale		= ($a2-$a1)/$total; 		// angular scale.  degrees per inch (or whatever units $fs is in).  used for proportional spacing
		$vscale 	= $fs/self::unitsperem; 	// vertical scale. inches per font unit.  used for vertical offsets

		// Calculate Array of Glyph Midline Angles
		$centers[0] = ($spacing=="mono") ? $a1 + $awidth/2 : $a1 + self::widths(ord($glyphs[0]))*$ascale/self::unitsperem/2;
		$widths[0]	= self::widths(ord($glyphs[0]));
		for ($i=1; $i<$n; $i++){
			$d = (self::widths(ord($glyphs[$i-1])) + self::widths(ord($glyphs[$i])))/2;
			$centers[$i] = ($spacing=="mono") ? $centers[$i-1] + $awidth : $centers[$i-1] + $d*$ascale/self::unitsperem;
			$widths[$i]	= self::widths(ord($glyphs[$i]));

		}

		// If text goes ccw, might need to push baseline outward, if CW, might need to pull baseline inward, depending on desired vertical anchor position
		// Bug:  if BOTH "m" and "t" are present, this will result in offsetting by both amounts...but you can blame that on the input
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$dr = self::capheight*$vscale/2;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}
		if (strpos($anchor, "t")!==FALSE){
			$dr = self::ascent*$vscale;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}

		// Emit glyphs.  For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$text = "";
		for ($i=0; $i<$n; $i++){
			$c		= cos($centers[$i]*self::DEG2RAD);
			$s		= sin($centers[$i]*self::DEG2RAD);
			$x 		= ($awidth>0) ? $rglyph*$c + $widths[$i]/2*$s*$vscale : $rglyph*$c - $widths[$i]/2*$s*$vscale;
			$y 		= ($awidth>0) ? $rglyph*$s - $widths[$i]/2*$c*$vscale : $rglyph*$s + $widths[$i]/2*$c*$vscale;
			$rot	= ($awidth>0) ? $centers[$i] + 90 : $centers[$i] - 90;
			$text .=  self::print($glyphs[$i], $x, $y, $rot, 1);
		}
		return self::textblock($fs, $text);

	}	 	// TEXT ARC -- Circular, centered at origin, fit between two angles
	public static function arcat($text, $fs, $r, $a0, $sense, $anchor, $expansion=1){
		$total 		= 0;
		$glyphs		= [];
		$widths		= [];
		$angles		= [];

		// Tabulate Array of individual linear glyph widths, and total width
		foreach (str_split($text) as $letter){
			$total 		+= self::widths(ord($letter))*$expansion;
			$widths[] 	= self::widths(ord($letter))*$expansion;
			$glyphs[]	= $letter;
		}
		$span			= $total*$fs/self::unitsperem/$r/self::DEG2RAD;// in degrees
		$scale 			= $span/$total;
		$vscale			= $fs/self::unitsperem;

		// Calculate Array of Glyph Midline Angles
		$sign 			= ($sense=="ccw") ? 1 : -1;
		$centerangle[0] = ($sense=="ccw") ? $a0 + $scale*$widths[0]/2 : $a0 - $scale*$widths[0]/2;
		if (strpos($anchor, "c")!==FALSE) {	$centerangle[0] -= $sign*$span/2;	} // This should be made the default.
		if (strpos($anchor, "r")!==FALSE) {	$centerangle[0] -= $sign*$span;		}
		for ($i=1; $i<count($glyphs); $i++){
			$centerangle[$i] = $centerangle[$i-1] + $sign*($widths[$i-1]+$widths[$i])/2*$scale;
		}

		// For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::capheight*$vscale/2 : -self::capheight*$vscale/2;
		}
		if (strpos($anchor, "t")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::ascent*$vscale : -self::ascent*$vscale;
		}
		$printedtext = "";
		for ($i=0; $i<count($glyphs); $i++){
			$c = cos($centerangle[$i]*self::DEG2RAD);
			$s = sin($centerangle[$i]*self::DEG2RAD);
			if ($sense=="cw"){
				$x 	= $rglyph*$c - $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s + $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]-90, $expansion);
			} else {
				$x 	= $rglyph*$c + $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s - $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]+90, $expansion);
			}
		}
		return self::textblock($fs, $printedtext);
	}			// TEXT ARC -- Circular, arbitrary center, anchored at a given angle

	// ************************** Label batches, multiple text with same font size, all in one text block
	public static function labelsxy($fontsize, $labels){
		$contents = "";
		foreach ($labels as $labeldat){
			// Gather necessary information
			list($text, $x0, $y0, $anchor, $rot, $expansion) = $labeldat;
			$length		= self::strlen($string)*$expansion;
			$crot		= cos($rot*self::DEG2RAD);
			$srot		= sin($rot*self::DEG2RAD);

			// Calculate the location of the lower left corner
			$dx = $dy = 0;
			if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
			if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
			if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fontsize;}
			if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fontsize;}
			$x0 += $crot*$dx - $srot*$dy;
			$y0 += $srot*$dx + $crot*$dy;

			$contents.=self::print($string, $x0, $y0, $rot, $expansion);

		}
		return self::textblock($fontsize, $contents);
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle

	// *** "Block Mode Functions".  
	// Unlike everything else here, these do NOT return a full Text Mode Block, only a component
	// For now, these are used only by SERP Reports...
	public static function sprintnum($string, $fs, $x, $y, $decimals, $units=""){
		// print a decimal-aligned number...
		// "units" is essentially an arbitrary suffix...
		$number = sprintf("%01.".$decimals."f", floatval($string));
		$int = floor($number); // what about negative numbers?
		return PDFText::placecursor($x-self::strlen($int)*$fs, $y).PDFText::print($number.$units);
	}
	public static function wrap($string, $fs, $x, $y, $width){
		$words = explode(" ", $string);
		$lengths = [];
		foreach ($words as $word){
			$lengths[] = self::strlen($word);
			$space = self::strlen(" ");
		}
		$n = count($words);
		$contents = ""; $remainder=0;
		while($remainder>0){

		}

		foreach (array_chunk($words, 15) as $line){
			$contents.= self::print(implode(" ",$line), $x, $y, 0);
			$y-=$fs;
		}
		return $contents;
	}

	// ************
	private static function textblock($fontsize, $contents){
		return PDFText::textmode(PDFText::setfont(self::nick, $fontsize).$contents);
	}
	private static function type($text, $fs, $x, $y){
		if (is_array($text)){
			$labels = "";
			foreach ($text as $label){
				$labels.= PDFText::shiftcursor($dx, $dy).PDFText::print($label);
			}

		} else {
			$labels = PDFText::shiftcursor($dx, $dy).PDFText::print($text);
		}
		return PDFText::textmode(PDFText::setfont($nickname, $fs).$labels);
	}
	private static function print($string, $x0, $y0, $rot, $expansion=1){
		// I could significantly compact the content stream if rot=0 and/or expansion=1....
		$c 			= cos($rot*self::DEG2RAD);
		$s 			= sin($rot*self::DEG2RAD);
		$expand 	= ($expansion==1) ? "" : PDFText::expand($expansion);
		return PDFText::resetcursor($c, $s, -$s, $c, $x0, $y0).$expand.PDFText::print($string);
	}						// FOUNDATION -- basic printing, used by all other routines...
	private static function strlen($text){
		$len = 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}
		return $len/self::unitsperem;
	}						  // Width of a string printed linearly and normally
	private static function widths($i){
		if ($i>31 && $i<127){
			// ASCII characters
			return self::widths[$i-32];
		} elseif ($i==0 || $i==8 || $i==29){
			return 0;
		} elseif ($i<0 || $i>255){
			return nul;
		} else {
			return 1000;
		}
	}
	private static function polycoefs($coords){
		$ax = $coords[0][0];
		$bx = 3*($coords[1][0]-$coords[0][0]);
		$cx = 3*($coords[0][0] - 2*$coords[1][0] + $coords[2][0]);
		$dx = (-$coords[0][0] + 3*$coords[1][0] - 3*$coords[2][0] + $coords[3][0]);

		$ay = $coords[0][1];
		$by = 3*($coords[1][1]-$coords[0][1]);
		$cy = 3*($coords[0][1] - 2*$coords[1][1] + $coords[2][1]);
		$dy = (-$coords[0][1] + 3*$coords[1][1] - 3*$coords[2][1] + $coords[3][1]);

		return [[$ax, $bx, $cx, $dx], [$ay, $by, $cy, $dy]];
	}					 // used by bezierarc and beziernode
	private static function polyval($coefs, $t){
		$x 		= $coefs[0][0] + ($coefs[0][1] + ($coefs[0][2] + $coefs[0][3]*$t)*$t)*$t;
		$dx 	= $coefs[0][1] + (2*$coefs[0][2] + 3*$coefs[0][3]*$t)*$t;
		$y 		= $coefs[1][0] + ($coefs[1][1] + ($coefs[1][2] + $coefs[1][3]*$t)*$t)*$t;
		$dy 	= $coefs[1][1] + (2*$coefs[1][2] + 3*$coefs[1][3]*$t)*$t;
		return [$x, $dx, $y, $dy];
	}					// used by bezierarc and beziernode}

}
class TexGyreLatinPDF{
	// URL and reserved PDF nickname
	const url 			= fontroot."TeXGyreTermes-Regular.ttf";
	const nick			= "ftexgyre";

	// Font Metrics
	const ulinepos		= -150;
	const ulinethick	= 50;
	const unitsperem	= 1000;
	const firstchar		= 0;
	const lastchar		= 255;
	const ascent		= 783;
	const descent		= -217;
	const linegap		= 90;	// I can't figure out what it's supposed to be.  I just set it equal to Quicksand
	const capheight		= 655;	// An estimation based on the height of "B".

	// Widths Array (ASCII characters, indices 32-127)
	const widths = [250,333,408,500,500,833,778,180,333,333,500,564,250,333,250,278,500,500,500,500,500,500,500,500,500,500,278,278,564,564,564,444,921,722,667,667,722,611,556,722,722,333,389,722,611,889,722,722,556,722,667,556,611,722,722,944,722,722,611,333,278,333,469,500,333,444,500,444,500,444,333,500,500,278,278,500,278,778,500,500,500,500,333,389,278,500,500,722,500,500,444,480,400,480,541,0];

	// Misc Data
	const DEG2RAD		= M_PI/180;


	// ************************** Single Labels.  Each label emitted within its own text block
	public static function labelxy($text, $fs, $x0, $y0, $anchor, $rot, $expansion=1){
		// Gather necessary information
		$length		= self::strlen($text)*$fs*$expansion; // in em
		$crot		= cos($rot*self::DEG2RAD);
		$srot		= sin($rot*self::DEG2RAD);

		// Calculate the location of the lower left corner
		$dx = $dy = 0;
		if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
		if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
		if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fs;}
		$x0 += $crot*$dx - $srot*$dy;
		$y0 += $srot*$dx + $crot*$dy;

		return self::textblock($fs, self::print($text, $x0, $y0, $rot, $expansion));
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle
	public static function labelfromto($text, $x1, $y1, $x2, $y2, $vanchor="b"){
		// Print text along the line from (x1, y1) to (x2, y2), font size adjusted to fill the length of the line

		// Length of the string in font units
		$len	= 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}

		// Layout of the Baseline
		$dx		= $x2-$x1;
		$dy		= $y2-$y1;
		$lem	= $len/self::unitsperem;  // Gives length of string in units of "em"
		$lphys	= sqrt($dx*$dx+$dy*$dy);
		$fontsize 	= round($lphys/$lem, 3);
		$c			= $dx/$lphys;
		$s			= $dy/$lphys;

		// Shift text to desired baseline
		//if (strpos($anchor, "m")!==FALSE){$voffset = -self::xheight/self::unitsperem*$fs;}
		//if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		if ($vanchor=="m"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		if ($vanchor=="t"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		return self::textblock($fontsize, PDFText::resetcursor($c, $s, -$s, $c, $x1, $y1).PDFText::print($text));
	}
	public static function bezierarc($text, $fs, $coords, $anchor, $expansion=1){
		// Place text along a single Bezier Segment, variously aligned....

		$n 			= strlen($text);
		$chars 		= str_split($text);
		$coefs 		= self::polycoefs($coords);
		$voffset 	= 0;
		if (strpos($anchor, "m")!==FALSE){$voffset = -(self::ascent+self::descent)/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}

		$contents = "";
		if ($anchor=="fit"){
			// ***** Space the letters evenly across the entire bezier section
			for ($i=0; $i<$n; $i++){
				$hw 					= self::widths(ord($chars[$i]))*$fs/self::unitsperem/2;
				$t 						= (0.5+$i)/$n;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
				$theta					= atan2($dy,$dx);
				$c 						= cos($theta);
				$s 						= sin($theta);
				$dx						= -$c*$hw - $s*$voffset;
				$dy						= -$s*$hw + $c*$voffset;
				$contents 		.=  self::print($chars[$i], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
			}
		} else {
			// ***** Space the letters proportionally, aligned left, right, or center to the bezier section

			// Tabulate glyph widths, in page units, including a placeholder of zero width at each end
			$widths = $xlist = $ylist = $theta = [];
			$widths[] = 0;
			foreach (str_split($text) as $letter){
				$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
			}
			$widths[] = 0;

			// ***** Align and Distribute Glyphs along the Curve
			if (strpos($anchor, "c")!==FALSE){
				// Centered  (For simplicity, just use "dsdt" at center for entire string)
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0.5);
				$dsdt = sqrt($dx*$dx + $dy*$dy)/$expansion;
				$total = array_sum($widths);
				$t = 0.5 - $total/2/$dsdt;
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/$dsdt;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}

			} elseif (strpos($anchor, "r")!==FALSE){
				// Right-Aligned
				$t = 1;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 1);
				for ($i=$n-1; $i>=0; $i--){
					$t			-= ($widths[$i+2]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[$i]	= $x;
					$ylist[$i]	= $y;
					$theta[$i] 	= atan2($dy,$dx);
				}

			} else {
				// Left-Aligned (default)
				$t		= 0;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0);
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}
			}

			// Print Glyphs
			for ($i=0; $i<$n; $i++){
				$hw 	= $widths[$i+1]/2;
				$c 		= cos($theta[$i]);
				$s 		= sin($theta[$i]);
				$dx		= -$c*$hw - $s*$voffset;
				$dy		= -$s*$hw + $c*$voffset;
				$contents .=  self::print($chars[$i], $xlist[$i]+$dx, $ylist[$i]+$dy, $theta[$i]/self::DEG2RAD);
			}
		}
		return self::textblock($fs, $contents);
	}				  // TEXT ARC -- Fit along a single Bezier section.  Input four coordinate pairs
	public static function beziernode($text, $fs, $coords, $anchor, $expansion=1){
		// Given an array of 7 nodes in "coords", representing two adjacent segments of a bezier spline, centers the string at the central node.
		// (For simplicity, just uses "dsdt" at node for entire string)

		$n 							= strlen($text);
		$chars 						= str_split($text);
		$voffset 					= 0;
		$coefs1						= self::polycoefs(array_slice($coords, 0, 4));
		$coefs2						= self::polycoefs(array_slice($coords, 3, 4));
		if (strpos($anchor, "m")!==FALSE){$voffset = -self::xheight/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		list($x, $dx1, $y, $dy1) 	= self::polyval($coefs1, 1);
		list($x, $dx2, $y, $dy2) 	= self::polyval($coefs2, 0);
		$dsdt						= (sqrt($dx1*$dx1+$dy1*$dy1) + sqrt($dx2*$dx2+$dy2*$dy2)) /2/$expansion;

		// Tabulate glyph widths, in page units
		$widths = []; $widths[] = 0;
		foreach (str_split($string) as $letter){
			$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
		}


		// Print Glyphs
		$t = 1 - array_sum($widths)/2/$dsdt;
		$contents = "";
		for ($i=1; $i<=$n; $i++){
			$t		+= ($widths[$i]+$widths[$i-1])/2/$dsdt;
			if ($t<1){
				list($x, $dx, $y, $dy) = self::polyval($coefs1, $t);
			} else {
				list($x, $dx, $y, $dy) = self::polyval($coefs2, $t-1);
			}
			$theta 	= atan2($dy,$dx);
			$c 		= cos($theta);
			$s 		= sin($theta);
			$hw 	= $widths[$i]/2;
			$dx		= -$c*$hw - $s*$voffset;
			$dy		= -$s*$hw + $c*$voffset;
			$contents .=  self::print($chars[$i-1], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
		}
		return self::textblock($fs, $contents);

	}				 // TEXT ARC -- Anchored to a node between two Bezier sections
	public static function arcfromto($text, $fs, $r, $a1, $a2, $anchor, $spacing="mono"){
		// Space out glyphs along a circular arc of radius $r, with centers spaced evenly and boudaries inside $a1 to $a2,
		// oriented so that the text reads from a1-to-a2.  Angles CCW from right.  Anchor can be "b"ottom, "m"iddle, or "t"op.
		// Set spacing="even" to use equal spacing between glyphs -- better for wide spacings.  Otherwise glyph spacing is proportional.


		// Gather preliminary information
		$total 		= self::strlen($text);
		$glyphs		= str_split($text);
		$n			= count($glyphs);
		$awidth		= ($a2-$a1)/$n; 			// angular width.  degrees per glyph.  used for equal spacing
		$ascale		= ($a2-$a1)/$total; 		// angular scale.  degrees per inch (or whatever units $fs is in).  used for proportional spacing
		$vscale 	= $fs/self::unitsperem; 	// vertical scale. inches per font unit.  used for vertical offsets

		// Calculate Array of Glyph Midline Angles
		$centers[0] = ($spacing=="mono") ? $a1 + $awidth/2 : $a1 + self::widths(ord($glyphs[0]))*$ascale/self::unitsperem/2;
		$widths[0]	= self::widths(ord($glyphs[0]));
		for ($i=1; $i<$n; $i++){
			$d = (self::widths(ord($glyphs[$i-1])) + self::widths(ord($glyphs[$i])))/2;
			$centers[$i] = ($spacing=="mono") ? $centers[$i-1] + $awidth : $centers[$i-1] + $d*$ascale/self::unitsperem;
			$widths[$i]	= self::widths(ord($glyphs[$i]));

		}

		// If text goes ccw, might need to push baseline outward, if CW, might need to pull baseline inward, depending on desired vertical anchor position
		// Bug:  if BOTH "m" and "t" are present, this will result in offsetting by both amounts...but you can blame that on the input
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$dr = self::capheight*$vscale/2;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}
		if (strpos($anchor, "t")!==FALSE){
			$dr = self::ascent*$vscale;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}

		// Emit glyphs.  For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$text = "";
		for ($i=0; $i<$n; $i++){
			$c		= cos($centers[$i]*self::DEG2RAD);
			$s		= sin($centers[$i]*self::DEG2RAD);
			$x 		= ($awidth>0) ? $rglyph*$c + $widths[$i]/2*$s*$vscale : $rglyph*$c - $widths[$i]/2*$s*$vscale;
			$y 		= ($awidth>0) ? $rglyph*$s - $widths[$i]/2*$c*$vscale : $rglyph*$s + $widths[$i]/2*$c*$vscale;
			$rot	= ($awidth>0) ? $centers[$i] + 90 : $centers[$i] - 90;
			$text .=  self::print($glyphs[$i], $x, $y, $rot, 1);
		}
		return self::textblock($fs, $text);

	}	 	// TEXT ARC -- Circular, centered at origin, fit between two angles
	public static function arcat($text, $fs, $r, $a0, $sense, $anchor, $expansion=1){
		$total 		= 0;
		$glyphs		= [];
		$widths		= [];
		$angles		= [];

		// Tabulate Array of individual linear glyph widths, and total width
		foreach (str_split($text) as $letter){
			$total 		+= self::widths(ord($letter))*$expansion;
			$widths[] 	= self::widths(ord($letter))*$expansion;
			$glyphs[]	= $letter;
		}
		$span			= $total*$fs/self::unitsperem/$r/self::DEG2RAD;// in degrees
		$scale 			= $span/$total;
		$vscale			= $fs/self::unitsperem;

		// Calculate Array of Glyph Midline Angles
		$sign 			= ($sense=="ccw") ? 1 : -1;
		$centerangle[0] = ($sense=="ccw") ? $a0 + $scale*$widths[0]/2 : $a0 - $scale*$widths[0]/2;
		if (strpos($anchor, "c")!==FALSE) {	$centerangle[0] -= $sign*$span/2;	} // This should be made the default.
		if (strpos($anchor, "r")!==FALSE) {	$centerangle[0] -= $sign*$span;		}
		for ($i=1; $i<count($glyphs); $i++){
			$centerangle[$i] = $centerangle[$i-1] + $sign*($widths[$i-1]+$widths[$i])/2*$scale;
		}

		// For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::capheight*$vscale/2 : -self::capheight*$vscale/2;
		}
		if (strpos($anchor, "t")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::ascent*$vscale : -self::ascent*$vscale;
		}
		$printedtext = "";
		for ($i=0; $i<count($glyphs); $i++){
			$c = cos($centerangle[$i]*self::DEG2RAD);
			$s = sin($centerangle[$i]*self::DEG2RAD);
			if ($sense=="cw"){
				$x 	= $rglyph*$c - $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s + $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]-90, $expansion);
			} else {
				$x 	= $rglyph*$c + $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s - $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]+90, $expansion);
			}
		}
		return self::textblock($fs, $printedtext);
	}			// TEXT ARC -- Circular, arbitrary center, anchored at a given angle

	// ************************** Label batches, multiple text with same font size, all in one text block
	public static function labelsxy($fontsize, $labels){
		$contents = "";
		foreach ($labels as $labeldat){
			// Gather necessary information
			list($text, $x0, $y0, $anchor, $rot, $expansion) = $labeldat;
			$length		= self::strlen($string)*$expansion;
			$crot		= cos($rot*self::DEG2RAD);
			$srot		= sin($rot*self::DEG2RAD);

			// Calculate the location of the lower left corner
			$dx = $dy = 0;
			if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
			if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
			if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fontsize;}
			if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fontsize;}
			$x0 += $crot*$dx - $srot*$dy;
			$y0 += $srot*$dx + $crot*$dy;

			$contents.=self::print($string, $x0, $y0, $rot, $expansion);

		}
		return self::textblock($fontsize, $contents);
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle




	// ************
	private static function textblock($fontsize, $contents){
		return PDFText::textmode(PDFText::setfont(self::nick, $fontsize).$contents);
	}
	private static function type($text, $fs, $x, $y){
		if (is_array($text)){
			$labels = "";
			foreach ($text as $label){
				$labels.= PDFText::shiftcursor($dx, $dy).PDFText::print($label);
			}

		} else {
			$labels = PDFText::shiftcursor($dx, $dy).PDFText::print($text);
		}
		return PDFText::textmode(PDFText::setfont($nickname, $fs).$labels);
	}
	private static function print($string, $x0, $y0, $rot, $expansion=1){
		// I could significantly compact the content stream if rot=0 and/or expansion=1....
		$c 			= cos($rot*self::DEG2RAD);
		$s 			= sin($rot*self::DEG2RAD);
		$expand 	= ($expansion==1) ? "" : PDFText::expand($expansion);
		return PDFText::resetcursor($c, $s, -$s, $c, $x0, $y0).$expand.PDFText::print($string);
	}						// FOUNDATION -- basic printing, used by all other routines...
	private static function strlen($text){
		$len = 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}
		return $len/self::unitsperem;
	}						  // Width of a string printed linearly and normally
	private static function widths($i){
		if ($i>31 && $i<127){
			// ASCII characters
			return self::widths[$i-32];
		} elseif ($i==0 || $i==8 || $i==29){
			return 0;
		} elseif ($i<0 || $i>255){
			return nul;
		} else {
			return 1000;
		}
	}
	private static function polycoefs($coords){
		$ax = $coords[0][0];
		$bx = 3*($coords[1][0]-$coords[0][0]);
		$cx = 3*($coords[0][0] - 2*$coords[1][0] + $coords[2][0]);
		$dx = (-$coords[0][0] + 3*$coords[1][0] - 3*$coords[2][0] + $coords[3][0]);

		$ay = $coords[0][1];
		$by = 3*($coords[1][1]-$coords[0][1]);
		$cy = 3*($coords[0][1] - 2*$coords[1][1] + $coords[2][1]);
		$dy = (-$coords[0][1] + 3*$coords[1][1] - 3*$coords[2][1] + $coords[3][1]);

		return [[$ax, $bx, $cx, $dx], [$ay, $by, $cy, $dy]];
	}					 // used by bezierarc and beziernode
	private static function polyval($coefs, $t){
		$x 		= $coefs[0][0] + ($coefs[0][1] + ($coefs[0][2] + $coefs[0][3]*$t)*$t)*$t;
		$dx 	= $coefs[0][1] + (2*$coefs[0][2] + 3*$coefs[0][3]*$t)*$t;
		$y 		= $coefs[1][0] + ($coefs[1][1] + ($coefs[1][2] + $coefs[1][3]*$t)*$t)*$t;
		$dy 	= $coefs[1][1] + (2*$coefs[1][2] + 3*$coefs[1][3]*$t)*$t;
		return [$x, $dx, $y, $dy];
	}					// used by bezierarc and beziernode}

}
class TexGyreBoldPDF{
	// URL and reserved PDF nickname
	const url 			= fontroot."TeXGyreTermes-Bold-Ascii.ttf";
	const nick			= "ftexgyrebold";

	// Font Metrics
	const ulinepos		= -100;
	const ulinethick	= 50;
	const unitsperem	= 1000;
	const firstchar		= 0;
	const lastchar		= 255;
	const ascent		= 795;
	const descent		= -205;
	const linegap		= 90;	// I can't figure out what it's supposed to be.  I just set it equal to Quicksand
	const capheight		= 676;	// An estimation based on the height of "B".

	// Widths Array (ASCII characters, indices 32-127)
	const widths = [250,333,408,500,500,833,778,180,333,333,500,564,250,333,250,278,500,500,500,500,500,500,500,500,500,500,278,278,564,564,564,444,921,722,667,667,722,611,556,722,722,333,389,722,611,889,722,722,556,722,667,556,611,722,722,944,722,722,611,333,278,333,469,500,333,444,500,444,500,444,333,500,500,278,278,500,278,778,500,500,500,500,333,389,278,500,500,722,500,500,444,480,400,480,541,0];

	// Misc Data
	const DEG2RAD		= M_PI/180;


	// ************************** Single Labels.  Each label emitted within its own text block
	public static function labelxy($text, $fs, $x0, $y0, $anchor, $rot, $expansion=1){
		// Gather necessary information
		$length		= self::strlen($text)*$fs*$expansion; // in em
		$crot		= cos($rot*self::DEG2RAD);
		$srot		= sin($rot*self::DEG2RAD);

		// Calculate the location of the lower left corner
		$dx = $dy = 0;
		if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
		if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
		if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fs;}
		$x0 += $crot*$dx - $srot*$dy;
		$y0 += $srot*$dx + $crot*$dy;

		return self::textblock($fs, self::print($text, $x0, $y0, $rot, $expansion));
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle
	public static function labelfromto($text, $x1, $y1, $x2, $y2, $vanchor="b"){
		// Print text along the line from (x1, y1) to (x2, y2), font size adjusted to fill the length of the line

		// Length of the string in font units
		$len	= 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}

		// Layout of the Baseline
		$dx		= $x2-$x1;
		$dy		= $y2-$y1;
		$lem	= $len/self::unitsperem;  // Gives length of string in units of "em"
		$lphys	= sqrt($dx*$dx+$dy*$dy);
		$fontsize 	= round($lphys/$lem, 3);
		$c			= $dx/$lphys;
		$s			= $dy/$lphys;

		// Shift text to desired baseline
		//if (strpos($anchor, "m")!==FALSE){$voffset = -self::xheight/self::unitsperem*$fs;}
		//if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		if ($vanchor=="m"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		if ($vanchor=="t"){
			$x1+=$fontsize*$c;
			$y1+=-$fontsize*$s;
		}
		return self::textblock($fontsize, PDFText::resetcursor($c, $s, -$s, $c, $x1, $y1).PDFText::print($text));
	}
	public static function bezierarc($text, $fs, $coords, $anchor, $expansion=1){
		// Place text along a single Bezier Segment, variously aligned....

		$n 			= strlen($text);
		$chars 		= str_split($text);
		$coefs 		= self::polycoefs($coords);
		$voffset 	= 0;
		if (strpos($anchor, "m")!==FALSE){$voffset = -(self::ascent+self::descent)/2/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}

		$contents = "";
		if ($anchor=="fit"){
			// ***** Space the letters evenly across the entire bezier section
			for ($i=0; $i<$n; $i++){
				$hw 					= self::widths(ord($chars[$i]))*$fs/self::unitsperem/2;
				$t 						= (0.5+$i)/$n;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
				$theta					= atan2($dy,$dx);
				$c 						= cos($theta);
				$s 						= sin($theta);
				$dx						= -$c*$hw - $s*$voffset;
				$dy						= -$s*$hw + $c*$voffset;
				$contents 		.=  self::print($chars[$i], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
			}
		} else {
			// ***** Space the letters proportionally, aligned left, right, or center to the bezier section

			// Tabulate glyph widths, in page units, including a placeholder of zero width at each end
			$widths = $xlist = $ylist = $theta = [];
			$widths[] = 0;
			foreach (str_split($text) as $letter){
				$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
			}
			$widths[] = 0;

			// ***** Align and Distribute Glyphs along the Curve
			if (strpos($anchor, "c")!==FALSE){
				// Centered  (For simplicity, just use "dsdt" at center for entire string)
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0.5);
				$dsdt = sqrt($dx*$dx + $dy*$dy)/$expansion;
				$total = array_sum($widths);
				$t = 0.5 - $total/2/$dsdt;
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/$dsdt;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}

			} elseif (strpos($anchor, "r")!==FALSE){
				// Right-Aligned
				$t = 1;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 1);
				for ($i=$n-1; $i>=0; $i--){
					$t			-= ($widths[$i+2]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[$i]	= $x;
					$ylist[$i]	= $y;
					$theta[$i] 	= atan2($dy,$dx);
				}

			} else {
				// Left-Aligned (default)
				$t		= 0;
				list($x, $dx, $y, $dy) 	= self::polyval($coefs, 0);
				for ($i=0; $i<$n; $i++){
					$t			+= ($widths[$i]+$widths[$i+1])/2/sqrt($dx*$dx+$dy*$dy)*$expansion;
					list($x, $dx, $y, $dy) 	= self::polyval($coefs, $t);
					$xlist[]	= $x;
					$ylist[]	= $y;
					$theta[] 	= atan2($dy,$dx);
				}
			}

			// Print Glyphs
			for ($i=0; $i<$n; $i++){
				$hw 	= $widths[$i+1]/2;
				$c 		= cos($theta[$i]);
				$s 		= sin($theta[$i]);
				$dx		= -$c*$hw - $s*$voffset;
				$dy		= -$s*$hw + $c*$voffset;
				$contents .=  self::print($chars[$i], $xlist[$i]+$dx, $ylist[$i]+$dy, $theta[$i]/self::DEG2RAD);
			}
		}
		return self::textblock($fs, $contents);
	}				  // TEXT ARC -- Fit along a single Bezier section.  Input four coordinate pairs
	public static function beziernode($text, $fs, $coords, $anchor, $expansion=1){
		// Given an array of 7 nodes in "coords", representing two adjacent segments of a bezier spline, centers the string at the central node.
		// (For simplicity, just uses "dsdt" at node for entire string)

		$n 							= strlen($text);
		$chars 						= str_split($text);
		$voffset 					= 0;
		$coefs1						= self::polycoefs(array_slice($coords, 0, 4));
		$coefs2						= self::polycoefs(array_slice($coords, 3, 4));
		if (strpos($anchor, "m")!==FALSE){$voffset = -self::xheight/self::unitsperem*$fs;}
		if (strpos($anchor, "t")!==FALSE){$voffset = -self::ascent/self::unitsperem*$fs;}
		list($x, $dx1, $y, $dy1) 	= self::polyval($coefs1, 1);
		list($x, $dx2, $y, $dy2) 	= self::polyval($coefs2, 0);
		$dsdt						= (sqrt($dx1*$dx1+$dy1*$dy1) + sqrt($dx2*$dx2+$dy2*$dy2)) /2/$expansion;

		// Tabulate glyph widths, in page units
		$widths = []; $widths[] = 0;
		foreach (str_split($string) as $letter){
			$widths[] 	= self::widths(ord($letter))*$fs/self::unitsperem;
		}


		// Print Glyphs
		$t = 1 - array_sum($widths)/2/$dsdt;
		$contents = "";
		for ($i=1; $i<=$n; $i++){
			$t		+= ($widths[$i]+$widths[$i-1])/2/$dsdt;
			if ($t<1){
				list($x, $dx, $y, $dy) = self::polyval($coefs1, $t);
			} else {
				list($x, $dx, $y, $dy) = self::polyval($coefs2, $t-1);
			}
			$theta 	= atan2($dy,$dx);
			$c 		= cos($theta);
			$s 		= sin($theta);
			$hw 	= $widths[$i]/2;
			$dx		= -$c*$hw - $s*$voffset;
			$dy		= -$s*$hw + $c*$voffset;
			$contents .=  self::print($chars[$i-1], $x+$dx, $y+$dy, $theta/self::DEG2RAD);
		}
		return self::textblock($fs, $contents);

	}				 // TEXT ARC -- Anchored to a node between two Bezier sections
	public static function arcfromto($text, $fs, $r, $a1, $a2, $anchor, $spacing="mono"){
		// Space out glyphs along a circular arc of radius $r, with centers spaced evenly and boudaries inside $a1 to $a2,
		// oriented so that the text reads from a1-to-a2.  Angles CCW from right.  Anchor can be "b"ottom, "m"iddle, or "t"op.
		// Set spacing="even" to use equal spacing between glyphs -- better for wide spacings.  Otherwise glyph spacing is proportional.


		// Gather preliminary information
		$total 		= self::strlen($text);
		$glyphs		= str_split($text);
		$n			= count($glyphs);
		$awidth		= ($a2-$a1)/$n; 			// angular width.  degrees per glyph.  used for equal spacing
		$ascale		= ($a2-$a1)/$total; 		// angular scale.  degrees per inch (or whatever units $fs is in).  used for proportional spacing
		$vscale 	= $fs/self::unitsperem; 	// vertical scale. inches per font unit.  used for vertical offsets

		// Calculate Array of Glyph Midline Angles
		$centers[0] = ($spacing=="mono") ? $a1 + $awidth/2 : $a1 + self::widths(ord($glyphs[0]))*$ascale/self::unitsperem/2;
		$widths[0]	= self::widths(ord($glyphs[0]));
		for ($i=1; $i<$n; $i++){
			$d = (self::widths(ord($glyphs[$i-1])) + self::widths(ord($glyphs[$i])))/2;
			$centers[$i] = ($spacing=="mono") ? $centers[$i-1] + $awidth : $centers[$i-1] + $d*$ascale/self::unitsperem;
			$widths[$i]	= self::widths(ord($glyphs[$i]));

		}

		// If text goes ccw, might need to push baseline outward, if CW, might need to pull baseline inward, depending on desired vertical anchor position
		// Bug:  if BOTH "m" and "t" are present, this will result in offsetting by both amounts...but you can blame that on the input
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$dr = self::capheight*$vscale/2;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}
		if (strpos($anchor, "t")!==FALSE){
			$dr = self::ascent*$vscale;
			$rglyph += ($awidth>0) ? $dr : -$dr;
		}

		// Emit glyphs.  For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$text = "";
		for ($i=0; $i<$n; $i++){
			$c		= cos($centers[$i]*self::DEG2RAD);
			$s		= sin($centers[$i]*self::DEG2RAD);
			$x 		= ($awidth>0) ? $rglyph*$c + $widths[$i]/2*$s*$vscale : $rglyph*$c - $widths[$i]/2*$s*$vscale;
			$y 		= ($awidth>0) ? $rglyph*$s - $widths[$i]/2*$c*$vscale : $rglyph*$s + $widths[$i]/2*$c*$vscale;
			$rot	= ($awidth>0) ? $centers[$i] + 90 : $centers[$i] - 90;
			$text .=  self::print($glyphs[$i], $x, $y, $rot, 1);
		}
		return self::textblock($fs, $text);

	}	 	// TEXT ARC -- Circular, centered at origin, fit between two angles
	public static function arcat($text, $fs, $r, $a0, $sense, $anchor, $expansion=1){
		$total 		= 0;
		$glyphs		= [];
		$widths		= [];
		$angles		= [];

		// Tabulate Array of individual linear glyph widths, and total width
		foreach (str_split($text) as $letter){
			$total 		+= self::widths(ord($letter))*$expansion;
			$widths[] 	= self::widths(ord($letter))*$expansion;
			$glyphs[]	= $letter;
		}
		$span			= $total*$fs/self::unitsperem/$r/self::DEG2RAD;// in degrees
		$scale 			= $span/$total;
		$vscale			= $fs/self::unitsperem;

		// Calculate Array of Glyph Midline Angles
		$sign 			= ($sense=="ccw") ? 1 : -1;
		$centerangle[0] = ($sense=="ccw") ? $a0 + $scale*$widths[0]/2 : $a0 - $scale*$widths[0]/2;
		if (strpos($anchor, "c")!==FALSE) {	$centerangle[0] -= $sign*$span/2;	} // This should be made the default.
		if (strpos($anchor, "r")!==FALSE) {	$centerangle[0] -= $sign*$span;		}
		for ($i=1; $i<count($glyphs); $i++){
			$centerangle[$i] = $centerangle[$i-1] + $sign*($widths[$i-1]+$widths[$i])/2*$scale;
		}

		// For each glyph, offset the cursor according to the anchor, then rotate to the midline angle
		$rglyph = $r;
		if (strpos($anchor, "m")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::capheight*$vscale/2 : -self::capheight*$vscale/2;
		}
		if (strpos($anchor, "t")!==FALSE){
			$rglyph += ($sense=="ccw") ? self::ascent*$vscale : -self::ascent*$vscale;
		}
		$printedtext = "";
		for ($i=0; $i<count($glyphs); $i++){
			$c = cos($centerangle[$i]*self::DEG2RAD);
			$s = sin($centerangle[$i]*self::DEG2RAD);
			if ($sense=="cw"){
				$x 	= $rglyph*$c - $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s + $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]-90, $expansion);
			} else {
				$x 	= $rglyph*$c + $widths[$i]*$vscale*$s/2;
				$y 	= $rglyph*$s - $widths[$i]*$vscale*$c/2;
				$printedtext .=  self::print($glyphs[$i], $x, $y, $centerangle[$i]+90, $expansion);
			}
		}
		return self::textblock($fs, $printedtext);
	}			// TEXT ARC -- Circular, arbitrary center, anchored at a given angle

	// ************************** Label batches, multiple text with same font size, all in one text block
	public static function labelsxy($fontsize, $labels){
		$contents = "";
		foreach ($labels as $labeldat){
			// Gather necessary information
			list($text, $x0, $y0, $anchor, $rot, $expansion) = $labeldat;
			$length		= self::strlen($string)*$expansion;
			$crot		= cos($rot*self::DEG2RAD);
			$srot		= sin($rot*self::DEG2RAD);

			// Calculate the location of the lower left corner
			$dx = $dy = 0;
			if (strpos($anchor, "c")!==FALSE){$dx = -$length/2;}
			if (strpos($anchor, "r")!==FALSE){$dx = -$length; }
			if (strpos($anchor, "m")!==FALSE){$dy = -self::ascent/2/self::unitsperem*$fontsize;}
			if (strpos($anchor, "t")!==FALSE){$dy = -self::ascent/self::unitsperem*$fontsize;}
			$x0 += $crot*$dx - $srot*$dy;
			$y0 += $srot*$dx + $crot*$dy;

			$contents.=self::print($string, $x0, $y0, $rot, $expansion);

		}
		return self::textblock($fontsize, $contents);
	}		   // TEXT LINE -- any corner or center pinned to given (x,y), text tilted to given angle




	// ************
	private static function textblock($fontsize, $contents){
		return PDFText::textmode(PDFText::setfont(self::nick, $fontsize).$contents);
	}
	private static function type($text, $fs, $x, $y){
		if (is_array($text)){
			$labels = "";
			foreach ($text as $label){
				$labels.= PDFText::shiftcursor($dx, $dy).PDFText::print($label);
			}

		} else {
			$labels = PDFText::shiftcursor($dx, $dy).PDFText::print($text);
		}
		return PDFText::textmode(PDFText::setfont($nickname, $fs).$labels);
	}
	private static function print($string, $x0, $y0, $rot, $expansion=1){
		// I could significantly compact the content stream if rot=0 and/or expansion=1....
		$c 			= cos($rot*self::DEG2RAD);
		$s 			= sin($rot*self::DEG2RAD);
		$expand 	= ($expansion==1) ? "" : PDFText::expand($expansion);
		return PDFText::resetcursor($c, $s, -$s, $c, $x0, $y0).$expand.PDFText::print($string);
	}						// FOUNDATION -- basic printing, used by all other routines...
	private static function strlen($text){
		$len = 0;
		foreach (str_split($text) as $letter){
			$len+= self::widths(ord($letter));
		}
		return $len/self::unitsperem;
	}						  // Width of a string printed linearly and normally
	private static function widths($i){
		if ($i>31 && $i<127){
			// ASCII characters
			return self::widths[$i-32];
		} elseif ($i==0 || $i==8 || $i==29){
			return 0;
		} elseif ($i<0 || $i>255){
			return nul;
		} else {
			return 1000;
		}
	}
	private static function polycoefs($coords){
		$ax = $coords[0][0];
		$bx = 3*($coords[1][0]-$coords[0][0]);
		$cx = 3*($coords[0][0] - 2*$coords[1][0] + $coords[2][0]);
		$dx = (-$coords[0][0] + 3*$coords[1][0] - 3*$coords[2][0] + $coords[3][0]);

		$ay = $coords[0][1];
		$by = 3*($coords[1][1]-$coords[0][1]);
		$cy = 3*($coords[0][1] - 2*$coords[1][1] + $coords[2][1]);
		$dy = (-$coords[0][1] + 3*$coords[1][1] - 3*$coords[2][1] + $coords[3][1]);

		return [[$ax, $bx, $cx, $dx], [$ay, $by, $cy, $dy]];
	}					 // used by bezierarc and beziernode
	private static function polyval($coefs, $t){
		$x 		= $coefs[0][0] + ($coefs[0][1] + ($coefs[0][2] + $coefs[0][3]*$t)*$t)*$t;
		$dx 	= $coefs[0][1] + (2*$coefs[0][2] + 3*$coefs[0][3]*$t)*$t;
		$y 		= $coefs[1][0] + ($coefs[1][1] + ($coefs[1][2] + $coefs[1][3]*$t)*$t)*$t;
		$dy 	= $coefs[1][1] + (2*$coefs[1][2] + 3*$coefs[1][3]*$t)*$t;
		return [$x, $dx, $y, $dy];
	}					// used by bezierarc and beziernode}

}
class TTFFont{
	// Data Relevant to PDF
	public static function echopermissions($url){
		// Get the copyright notice from the "name" table, and the "fsType" from the OS/2 table
		$handle		= fopen($url,"r");
		$offsets	= TTFRead::offsets($handle);


		// NAME Table (copyright notice, license info))
		$psname				= TTFFont::searchname($handle, $offsets["name"], 6);
		$copyrightnotice	= TTFFont::searchname($handle, $offsets["name"], 0);
		$licenseinfo		= TTFFont::searchname($handle, $offsets["name"], 13);
		$licenseurl			= TTFFont::searchname($handle, $offsets["name"], 14);


		// OS/2 Table (Embedding Permissions)
		fseek($handle, $offsets["OS/2"]+8, SEEK_SET);
		$fstype = TTFRead::uint16($handle);
		$flags = $fstype & 0x000F;
		$embeddingpermissions = "";
		if ($flags == 0){ $embeddingpermissions = "Installable Embedding.  The font can be embedded, and the embedded font can be susequently installed.";}
		if ($flags == 2){ $embeddingpermissions = "Restricted Licence Embedding.  Consult owner before you do anything with this font.";}
		if ($flags == 4){ $embeddingpermissions = "Preview and Print Embedding.  You can embed the font, but only for viewing and printing the document.  Read Only.";}
		if ($flags == 8){ $embeddingpermissions = "Editable Embedding.  You can make changes to the document using the embedded font, but you still can't change alter the font (I think).";}
		if ($flags & 0x0100){ $embeddingpermissions.= "  No subsetting.  You can't subset before embedding, either.";}
		if ($flags & 0x0200){ $embeddingpermissions.= "  Bitmap only.  You can only embed bitmaps.";}

		fclose($handle);

		echo ("FONT PERMISSIONS FOR:  ".$psname."\n");
		echo ("     Copyright Notice:             ".$copyrightnotice."\n");
		echo ("     License Info:                 ".$licenseinfo."\n");
		echo ("     Licents URL:                  ".$licenseurl."\n");
		echo ("     Embedding Permissions:        ".$embeddingpermissions."\n\n");
	}
	public static function pdfobjects($i, $url){
		$handle					= fopen($url,"r");
		$offsets				= TTFRead::offsets($handle);

		// ************ Gather Data from the Scattered Locations in the TTF file
		// POST Table (Italic angle, Monospaced flag, Underline metrics)
		fseek($handle, $offsets["post"]+4, SEEK_SET);
		$data["italicangle"]	= TTFRead::fixed($handle);
		fseek($handle, $offsets["post"]+12, SEEK_SET);
		$monospaced				= TTFRead::uint32($handle);

		// HEAD Table (Units Per Em, BBox)
		fseek($handle, $offsets["head"]+18, SEEK_SET);
		$data["unitsperem"] 	= TTFRead::uint16($handle);
		fseek($handle, $offsets["head"]+36, SEEK_SET);
		$xmin					= TTFRead::fword($handle);
		$ymin					= TTFRead::fword($handle);
		$xmax					= TTFRead::fword($handle);
		$ymax					= TTFRead::fword($handle);
		$data["bbox"]			= [$xmin, $ymin, $xmax, $ymax];

		// HHEA Table (ascent, descent, number of width measurements)
		fseek($handle, $offsets["hhea"]+4, SEEK_SET);
		$data["ascent"]			= TTFRead::fword($handle);
		$data["descent"]		= TTFRead::fword($handle);
		fseek($handle, $offsets["hhea"]+34, SEEK_SET);
		$nwidths				= TTFRead::uint16($handle);

		// NAME Table (postscript name, italic flag)
		$data["psname"]			= TTFFont::searchname($handle, $offsets["name"], 6);
		$style					= TTFFont::searchname($handle, $offsets["name"], 2);
		if (strpos($style, "Italic")===false){$italic = 0;} else {$italic=1;}
		if ( (strpos($data["psname"], "Sans")===false) && (strpos($data["psname"], "sans")===false)){$serif = 1;} else {$serif=0;}

		// Assemble italic, monospaced, and serif flags into "flags" variable
		$data["flags"] 			= 32 + $monospaced + 2*$serif + 64*$italic;

		// HMTX Table (Glyph Widths)
		$widthstuff 			= TTFFont::widthsarray($handle, $offsets);
		$data["firstchar"]		= $widthstuff["firstchar"];
		$data["lastchar"]		= $widthstuff["lastchar"];
		$data["widths"]			= $widthstuff["widths"];
		$data["missingwidth"]	= $widthstuff["missingwidth"];

		// Some kludge values....
		$data["capheight"]		= $data["ascent"];
		$data["stemv"] 			= 0;

		// NOTE!!!  This routine is currently not flagging "Sans" fonts correctly.  The "flags" variable usually indicates a serif font.
		// I could try getting the second byte of the "panose" variable in the "OS/2" table (serif characteristics. this number should be
		// >10 for sans fonts), but I don't like relying on OS/2 table, and I tried it and couldn't get it to work anyway.
		// For embedded fonts, however, I hope the flags variable is not important....
		fclose($handle);

		// ****************** Finished Gathering Data from Various and Sundry Tables.  Now Assemble into Font Descriptor etc. *********************
		// Font Dictionary
		$dictionarytags = [];
		$dictionarytags["/Type"]			= "/Font";
		$dictionarytags["/Subtype"]			= "/TrueType";
		$dictionarytags["/BaseFont"]		= "/".$data["psname"];
		$dictionarytags["/FirstChar"]		= $data["firstchar"];
		$dictionarytags["/LastChar"]		= $data["lastchar"];
		$dictionarytags["/Widths"]			= ($i+1)." 0 R";
		$dictionarytags["/FontDescriptor"]	= ($i+2)." 0 R";
		//$dictionarytags["/Encoding"]		= "/MacRomanEncoding";
		$dictionary = PDFFile::object($i, PDFFile::dictionary($dictionarytags));

		// Widths Array
		$widthlist = "";
		foreach ($data["widths"] as $width){
			$widthlist.= $width." ";
		}
		$widths = ($i+1)." 0 obj\n[".$widthlist."]\nendobj\n";

		// Font Descriptor
		$descriptortags	= [];
		$descriptortags["/Type"] 			= "/FontDescriptor";
		$descriptortags["/FontName"]		= "/".$data["psname"];
		$descriptortags["/FontFile2"] 		= ($i+3)." 0 R"; 		// ("FontFile2" for TrueType)
		$descriptortags["/Flags"]			= strval($data["flags"]);
		$descriptortags["/FontBBox"]		= "[".$data["bbox"][0]." ".$data["bbox"][1]." ".$data["bbox"][2]." ".$data["bbox"][3]."]";;
		$descriptortags["/ItalicAngle"]		= strval($data["italicangle"]);
		$descriptortags["/Ascent"]			= strval($data["ascent"]);
		$descriptortags["/Descent"]			= strval($data["descent"]);
		$descriptortags["/CapHeight"]		= strval($data["capheight"]);
		$descriptortags["/StemV"]			= strval($data["stemv"]);
		$descriptortags["/MissingWidth"]	= strval($data["missingwidth"]);
		$descriptor = PDFFile::object($i+2, PDFFile::dictionary($descriptortags));

		// Font File
		$font 			= file_get_contents($url);
		$len 			= strlen($font);
		//$filetags		= ["/Length"=>$len, "/Length1"=>$len];
		$filetags		= ["/Length1"=>$len]; // PDFFile::streamobject automatically adds "/Length" key...
		$file = PDFFile::streamobject($i+3, PDFFile::dictionary($filetags), $font);

		// Format as PDF Objects and return
		return [$dictionary, $widths, $descriptor, $file];

	}	 // Four Formatted PDF Objects containing a single font resource.  For embedding fonts in PDF
	public static function fontmetrics($url){
		$handle				= fopen($url,"r");
		$offsets				= TTFRead::offsets($handle);
		$data				= [];

		fseek($handle, $offsets["post"]+8, SEEK_SET);
		$data["ulinepos"]		= TTFRead::fword($handle);
		$data["ulinethick"]		= TTFRead::fword($handle);
		fseek($handle, $offsets["head"]+18, SEEK_SET);
		$data["unitsperem"] 	= TTFRead::uint16($handle);
		$widthstuff 			= TTFFont::widthsarray($handle, $offsets);
		$data["firstchar"]		= $widthstuff["firstchar"];
		$data["lastchar"]		= $widthstuff["lastchar"];
		$data["widths"]			= $widthstuff["widths"];
		fseek($handle, $offsets["hhea"]+4, SEEK_SET);
		$data["ascent"]			= TTFRead::fword($handle);
		$data["descent"]		= TTFRead::fword($handle);
		$data["linegap"]		= TTFRead::fword($handle);
		$data["capheight"]		= $data["ascent"]; // fix this later....

		return $data;
	}		// Font Metrics for the Content Writer to calculate and lay out glyphs on the page

	// Private helper functions
	private static function widthsarray($handle, $offsets){
		fseek($handle, $offsets["hmtx"], SEEK_SET);
		$missingwidth		= TTFRead::uint16($handle);

		fseek($handle, $offsets["hhea"]+34, SEEK_SET);
		$nwidths			= TTFRead::uint16($handle);
		//$nwidths			= min(256, $nwidths);//I'm restricting myself to 256 glyphs, to avoid encoding problems

		// Locate the MacRoman Subtable in the CMAP Table
		fseek($handle, $offsets["cmap"]+2, SEEK_SET);
		$ntables 			= TTFRead::uint16($handle);
		$i=0;
		while($i<$ntables){
			$platform 		= TTFRead::uint16($handle);
			$charset 		= TTFRead::uint16($handle);
			$subtableoffset = TTFRead::uint32($handle);
			if ($platform==1 && $charset==0){break;}
		}

		// Read the CMAP Subtable to get glyph indices
		fseek($handle, $offsets["cmap"]+$subtableoffset, SEEK_SET);
		$format 			= TTFRead::uint16($handle);
		$glyphindices 		= [];
		fseek($handle, $offsets["cmap"]+$subtableoffset+6, SEEK_SET);
		if ($format==0){
			// format 0 subtable
			$firstchar		= 0;
			$lastchar		= 255;
			$nglyphs		= 256;
			for ($i=0; $i<256; $i++){
				$glyphindices[] = TTFRead::uint8($handle);
			}
		} elseif ($format==6){
			// format 6 subtable
			$firstchar 		= TTFRead::uint16($handle);
			$nglyphs		= TTFRead::uint16($handle);
			$lastchar 		= $firstchar + $nglyphs - 1;
			for ($i=0; $i<$nglyphs; $i++){
				$glyphindices[] = TTFRead::uint16($handle);
			}
		}

		// Read the HMTX Table to get widths
		$widths = [];
		for ($i=0; $i<$nwidths; $i++){
			fseek($handle, $offsets["hmtx"]+$i*4, SEEK_SET);
			$widths[] = TTFRead::uint16($handle);
		}
		for ($i=$nwidths; $i<$nglyphs; $i++){
			$widths[] = $widths[$nwidths-1];
		}

		// Map the index-ordered widths to character-code-ordered widths
		$orderedwidths = [];
		//print_r(["firstchar"=>$firstchar, "lastchar"=>$lastchar, "widths"=>$widths, "glyphindices"=>$glyphindices]);
		for ($charcode=$firstchar; $charcode<=$lastchar; $charcode++){
			$orderedwidths[$charcode] = $widths[$glyphindices[$charcode]];
		}
		return ["firstchar"=>$firstchar, "lastchar"=>$lastchar, "widths"=>$orderedwidths, "missingwidth"=>$missingwidth];
	}
	private static function searchname($handle, $nametableoffset, $nname){
		$platformid1	= 1; // Mac
		$platformid2	= 0; // Roman script
		$languageid		= 0; // English

		fseek($handle, $nametableoffset+2, SEEK_SET);
		$count 			= TTFRead::uint16($handle);	// Number of Strings
		$stringoffset 	= TTFRead::uint16($handle);	// Offset from beginning of file to beginning of strings
		$i=0;
		while ($i<$count){
			fseek($handle, $nametableoffset + 6 + $i*12 , SEEK_SET);
			$platform	 	= TTFRead::uint16($handle);
			$charset		= TTFRead::uint16($handle);
			$language		= TTFRead::uint16($handle);
			$nameid			= TTFRead::uint16($handle);
			if ($platform==$platformid1 && $charset ==$platformid2 && $language==$languageid && $nameid==$nname){
				$namelength = TTFRead::uint16($handle);
				$nameoffset = TTFRead::uint16($handle);
				fseek($handle, $nametableoffset+$stringoffset, SEEK_SET);
				fseek($handle, $nameoffset, SEEK_CUR);
				return TTFRead::bytes($handle, $namelength);
				break;
			}
			$i++;
		}
	} // Useful:  Search name table for a specific name
}		// Parse TTF Font for metrics needed by BlockPrinter to calculate layouts
class TTFRead{
	// Standard Integer Data Types
	public static function bytes($handle, $n){
		return fread($handle,$n);
	}
	public static function int16($handle){
		$result = unpack("nname",fread($handle,2));
		$v = $result["name"];
		// Is this really necessary? I think so.  I think PHP does not offer pack/unpack as signed integer in Big Endian order,
		// so you have to read it as an unsigned integer in big endian order, then negate if necessary....
		if($v>=0x8000)
			$v -= 65536;
		return $v;
	}
	public static function int32($handle){
		$result = unpack("nname",fread($handle,4));
		$v = $result["name"];
		// Is this really necessary? I think so.  I think PHP does not offer pack/unpack as signed integer in Big Endian order,
		// so you have to read it as an unsigned integer in big endian order, then negate if necessary....
		if($v>=0x800000)
			$v -= 65536*256;
		return $v;
	}
	public static function uint8($handle){
		return ord(fread($handle,1));  // ALL TTF IS BIG ENDIAN!!! (Use unpack code "n" instead of "S")
	}			// Big Endian
	public static function uint16($handle){
		return unpack("nname", fread($handle,2))["name"];  // ALL TTF IS BIG ENDIAN!!! (Use unpack code "n" instead of "S")
	}			// Big Endian
	public static function uint32($handle){
		return unpack("Nname",fread($handle,4))["name"]; // ALL TTF IS BIG ENDIAN!!! (Use unpack code "N" instead of "L")
	}			 // Big Endian
	// TrueType Data Types
	public static function fixed($handle){
		$high 	= TTFRead::int16($handle);
		$low	= TTFRead::uint16($handle);

		//$high = unpack("Hhigh",fread($handle,2))["high"];
		//$low = unpack("Hlow",fread($handle,2))["low"];
		return $high.".".$low;

		//return Read::uint32($handle);
	}		// "Fixed" data type:  16.16 bit signed fixed point number
	public static function fword($handle){
		return TTFRead::int16($handle);
	}		// FWord:  	  16-bit signed integer that describes a quantity in FUnits, the smallest measurable distance in em space.
	public static function ufword($handle){
		return TTFRead::uint16($handle);
	}	   // uFWord:	 16-bit unsigned integer that describes a quantity in FUnits, the smallest measurable distance in em space.
	//
	public static function stringtype($id){
		$nameids = [
			0 => "Copyright notice",
			1 => "Font Family",
			2 => "Font Subfamily",
			3 => "Unique subfamily id",
			4 => "Full name",
			5 => "Version of the name table",
			6 => "Postscript name of the font",
			7 => "Trademark notice",
			8 => "Manufacturer name",
			9 => "Designer",
			10 => "Description",
			11 => "URL of font vendor",
			12 => "URL of font designer",
			13 => "License description",
			14 => "License information URL",
			15 => "Reserved",
			16 => "Preferred Family",
			17 => "Preferred Subfamily",
			18 => "Compatible",
			19 => "Sample text"
		];
		if (array_key_exists($id, $nameids)){
			return $nameids[$id];
		} else {
			return $id;
		}
	}
	public static function offsets($handle){
		fseek($handle, 4, SEEK_SET);
		$ntables = TTFRead::uint16($handle);
		fseek($handle, 6, SEEK_CUR);
		$offsets = [];
		for ($i=0; $i<$ntables; $i++){
			$a = unpack('A4tag/Nchecksum/Noffset/Nlength',fread($handle,16));
			$offsets[$a["tag"]] = $a["offset"];
		}
		return $offsets;
	}
}		// Read bytes from TTF file


// ****************************************************************************************************************
// ****************************************************************************************************************
// Static Libraries.  Relied upon by the routines above.
// Not meant to be called directly when constructing a document, except maybe Vector2D, and TTFFont::echopermissions($url), which might be useful.
class Vector2D{
	// Vector/Point Arithmetic
	public static function sum($a, $b){
		return [$a[0]+$b[0], $a[1]+$b[1]];
	}				 // Sum of two vectors
	public static function diff($a, $b){
		return [$a[0]-$b[0], $a[1]-$b[1]];
	}			 	// Difference of two vectors (relative vector)
	public static function scale($v, $s){
		return [$s*$v[0], $s*$v[1]];
	}			   // Scalar multiplication
	public static function ave($v1, $v2){
		return [($v1[0]+$v2[0])/2, ($v1[1]+$v2[1])/2];
	}			   // Average of two vectors (midpoint between two points)

	// Magnitudes
	public static function length2($v){
		return $v[0]*$v[0] + $v[1]*$v[1];
	}				 // Square of the length of a vector
	public static function length($v){
		return sqrt(Vector2D::length2($v));
	}				  // Length of a vector
	public static function distance2($v1, $v2){
		$dx = $v1[0]-$v2[0];
		$dy = $v1[1]-$v2[1];
		return $dx*$dx+$dy*$dy;
	}		 // Square of the distance between two points
	public static function distance($v1, $v2){
		return sqrt(Vector2D::distance2($v1, $v2));
	}		  // Distance between two points

	// Perpendicular Projection / Triangles / Arcs


	// Rotation
	public static function rotate($v, $a){
		$c = cos($a*M_PI/180);
		$s = sin($a*M_PI/180);
		return [$c*$v[0]-$s*$v[1], $s*$v[0]+$c*$v[1]];
	}
} 	   // 2D Vector Algebra.  Required for some of the PDFDraw and PDFGlyphPrinter layout calculations.  Copied from the VectorMath file.
class Arc2D{
	public static function bisect($a, $b, $c){
		$radiusa		= Vector2D::distance($a, $c);
		$radiusb 		= Vector2D::distance($b, $c);
		if (abs($radiusa - $radiusb) >0.001){echo("Bisectarc Warning:  The two points are not on the same circle.\n");print_r([$radiusa, $radiusb]);}

		$midchord 		= Vector2D::diff(Vector2D::midpoint($a, $b), $c);
		$m 				= Vector2D::length($midchord);
		$shortermid		= Vector2D::scale($midchord, $radiusa/$m);		// Midpoint of shorter arc joining a and b
		$longermid		= Vector2D::scale($midchord, -$radiusa/$m);		// Midpoint of longer arc joining a and b

		return [$shortermid, $longermid];

	}
	public static function spline($a, $b, $c){
		// construct a spline representing the smaller circular arcs connecting a and b with center c, as a single segment bezier spline
		// assumes both a and b are equidistant from c, and that they are not collinear, i.e. the two arcs are unequal, not a pair of semicircles

		// Arc Measurements
		$r 			= Vector2D::distance($a, $c);
		$halfab 	= Vector2D::distance($a, $b)/2;
		$w 			= sqrt($r*$r-$halfab*$halfab);
		$gamma 		= $r*$r/$w/$w;
		$delta 		= 4*$w/3/($r+$w);

		// Locate Control Points
		$chordmid 	= Vector2D::ave($a, $b);
		$d 			= Vector2D::sum($c, Vector2D::scale(Vector2D::diff($chordmid, $c), $gamma));
		$cp1 		= Vector2D::sum($a, Vector2D::scale(Vector2D::diff($d, $a), $delta));
		$cp2 		= Vector2D::sum($b, Vector2D::scale(Vector2D::diff($d, $b), $delta));

		return [$a, $cp1, $cp2, $b];
	}
	public static function splinepolar($r, $theta1, $theta2){
		// Endpoints of the Arc
		$p1 	= [$r*cos($theta1*M_PI/180), $r*sin($theta1*M_PI/180)];
		$p2 	= [$r*cos($theta2*M_PI/180), $r*sin($theta2*M_PI/180)];

		// Bezier control points for the arc
		$ab2 	= Vector2D::distance2($p1, $p2);
		$m 		= Vector2D::ave($p1, $p2);
		$w2 	= $r*$r - $ab2/4;
		$gam 	= $r*$r/$w2;
		$del 	= 4*sqrt($w2)/3/($r+sqrt($w2));
		$d		= Vector2D::scale($m, $gam);
		$pa 	= [(1-$del)*$p1[0] + $del*$d[0], (1-$del)*$p1[1] + $del*$d[1]];
		$pb 	= [(1-$del)*$p2[0] + $del*$d[0], (1-$del)*$p2[1] + $del*$d[1]];
		return [$p1, $pa, $pb, $p2];
	}
}		  // Circular Arc Bisections and Splines.  As far as I can tell, so far used ONLY in construction of horizontal sundial gnomon....

?>
