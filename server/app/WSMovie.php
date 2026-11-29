<?php

/*
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

/** CLASS DEFINITIONS **/
require_once('Webservice.php');
require_once('Movie.php');

/**
 * Movie operations.
 */
class WSMovie extends Webservice
{	
	/**
	 * Class constructor.
	 */
	public function __construct($ac)
	{
		parent::__construct($ac);
	}
	
	/**
	 * Runs the current request.
	 */
	public function runRequest() {
		// getting the request
		$er = $this->getRequest();
		if ($er != 0) {
			$this->returnRequest([ 'e' => $er ]);
		} else {
			switch ($this->ac) {
				case 'Movie/New':
					$this->newMovie();
					break;
				case 'Movie/NewPdf':
					$this->newMoviePdf();
					break;
				case 'Movie/List':
					$this->listMovies();
					break;
				case 'Movie/Update':
					$this->updateMovie();
					break;
				case 'Movie/Collaborators':
					$this->listCollaborators();
					break;
				case 'Movie/CollaboratorAdd':
					$this->addCollaborator();
					break;
				case 'Movie/CollaboratorRemove':
					$this->removeCollaborator();
					break;
				case 'Movie/OwnerChange':
					$this->changeOwner();
					break;
				case 'Movie/Info':
					$this->infoMovie();
					break;
				case 'Movie/Plugin':
					$this->setPlugin();
				case 'Movie/SetList':
					$this->getMovieSetList();
				case 'Movie/SetIndex':
					$this->setIndexMovie();
					break;
				case 'Movie/SetRender':
					$this->setRender();
					break;
				case 'Movie/SetShare':
					$this->setShare();
					break;
				case 'Movie/SetFPS':
					$this->setFPS();
					break;
				case 'Movie/SetShowtime':
					$this->setShowtime();
					break;
				case 'Movie/ShowtimeList':
					$this->getShowtimeList();
					break;
				case 'Movie/ShowtimeInst':
					$this->getShowtimeInst();
					break;
				case 'Movie/ShowtimeConf':
					$this->setShowtimeConf();
					break;
				case 'Movie/ShowtimeRemove':
					$this->setShowtimeRemove();
					break;
				case 'Movie/ShowtimeUpload':
					$this->setShowtimeUpload();
					break;
                case 'Movie/Export':
					$this->export();
					break;
                case 'Movie/ImportID':
					$this->importId();
					break;
                case 'Movie/ImportZip':
					$this->importZip();
					break;
                case 'Movie/ExportSite':
					$this->exportSite();
					break;
                case 'Movie/ExportIframe':
					$this->exportIframe();
					break;
                case 'Movie/ExportPwa':
					$this->exportPwa();
					break;
				case 'Movie/ExportMakers':
					$this->exportMakers();
					break;
				case 'Movie/ExportElearn':
					$this->exportElearn();
					break;
                case 'Movie/ExportPub':
					$this->exportPub();
					break;
                case 'Movie/ExportDesk':
					$this->exportDesk();
					break;
                case 'Movie/ExportCordova':
					$this->exportCordova();
					break;
                case 'Movie/Remove':
					$this->remove();
					break;
                case 'Movie/AcInfo':
					$this->acInfo();
					break;
                case 'Movie/Navigation':
					$this->navigation();
					break;
                case 'Movie/Notes':
					$this->notes();
					break;
                case 'Movie/SaveNote':
					$this->saveNote();
					break;
                case 'Movie/UnlockScenes':
					$this->unlock();
					break;
                case 'Movie/SaveContraptions':
					$this->saveContraptions();
					break;
                case 'Movie/SaveNarrative':
					$this->saveNarrative();
					break;
				case 'Movie/SaveElearning':
					$this->saveElearning();
					break;
				case 'Movie/GetElearning':
					$this->getElearning();
					break;
                case 'Movie/Republish':
					$this->republish();
					break;
				case 'Movie/ListSnippets':
					$this->listSnippets();
					break;
				case 'Movie/SaveSnippets':
					$this->saveSnippets();
					break;
				case 'Movie/LoadSnippets':
					$this->loadSnippets();
					break;
				case 'Movie/RemoveSnippets':
					$this->removeSnippets();
					break;
				default:
					$this->returnRequest([ 'e' => -9 ]);
					break;
			}
		}
	}
	
	/** PRIVATE/PROTECTED METHODS **/
	
	/**
	 * Creating a movie.
	 */
	private function newMovie() {
		// required fields received?
		if ($this->requiredFields(['title', 'id', 'author', 'copyright', 'copyleft', 'about', 'sizebig', 'sizesmall', 'moviesizetype', 'interval'])) {
			// preparing movie
			$mv = new Movie;
			$id = $mv->createMovie($this->req['id'], $this->user, $this->req['title'], $this->req['author'], $this->req['copyright'], $this->req['copyleft'], $this->req['about'], $this->req['sizebig'], $this->req['sizesmall'], $this->req['moviesizetype'], $this->req['interval']);
			if ($id === false) {
				// error while creating the movie
				$this->returnRequest([ 'e' => 2 ]);
			} else {
				// publishing the movie file
				if ($mv->loadMovie($id)) {
					if ($mv->publish()) {
						$this->returnRequest([ 'e' => 0, 'id' => $id ]);
					} else {
						// error while publishing the movie
						$this->returnRequest([ 'e' => 3 ]);
					}
				} else {
					// error while publishing the movie
					$this->returnRequest([ 'e' => 3 ]);
				}
				
			}
		}
	}

	/**
	 * Creating a movie from a PDF file.
	 */
	private function newMoviePdf() {
		// required fields received?
		if ($this->requiredFields(['id', 'author', 'interval', 'model'])) {
			// uploaded PDF file?
			if (!is_file('../../export/pdfmovie.pdf')) {
				// pdf file not found
				$this->returnRequest([ 'e' => 1 ]);
			} else {
				// rename source file
				$sourcefl = '../../export/pdfmovie_'.time().'.pdf';
				rename('../../export/pdfmovie.pdf', $sourcefl);

				// preparing movie
				$mv = new Movie;
				$id = $mv->createMoviePdf($this->req['id'], $this->user, $this->req['author'], $this->req['interval'], $sourcefl, ('../../third/' . $this->req['model']), '../movie');

				if ($id === false) {
					// error while creating the movie
					@unlink($sourcefl);
					$this->returnRequest([ 'e' => 2 ]);
				} else {
					// importing the movie
					$erimp = $mv->importZip($this->user, $id, true);
					if ($erimp == 0) {
						// movie created
						@unlink($sourcefl);
						$this->returnRequest([ 'e' => 0, 'id' => $id ]);
					} else {
						// error while importing the movie
						@unlink($sourcefl);
						$this->returnRequest([ 'e' => 3 ]);
					}
				}
			}
		}
	}
	
	/**
	 * Lists available movies for current user.
	 */
	private function listMovies() {
		$mv = new Movie;
		$mv->maintenance(); // run maintenance tasks?
		$list = $mv->listMovies($this->user, isset($this->req['owner']) && (trim($this->req['owner']) == 'true'));
		$this->returnRequest([ 'e' => 0, 'list' => $list ]);
	}
	
	/**
	 * Updates movie information.
	 */
	private function updateMovie() {
		// required fields received?
		if ($this->requiredFields(['id', 'data'])) {
			$mv = new Movie;
			$json = json_decode($this->req['data'], true);
			if (json_last_error() == JSON_ERROR_NONE) {
				// try to update
				$this->returnRequest($mv->update($this->req['id'], $json, $this->user));
			} else {
				// the update information is corrupted
				$this->returnRequest([ 'e' => 4, 'list' => [ ], 'reload' => false ]);
			}
		}
	}
	
	/**
	 * Lists the movie collaborators.
	 */
	private function listCollaborators() {
		// required fields received?
		if ($this->requiredFields(['id'])) {
			$mv = new Movie;
			$this->returnRequest($mv->listCollaborators($this->req['id'], $this->user));
		} else {
			$this->returnRequest([ 'e' => 2, 'list' => [ ] ]);
		}
	}
	
	/**
	 * Add a collaborator to a movie.
	 */
	private function addCollaborator() {
		// required fields received?
		if ($this->requiredFields(['id', 'email'])) {
			$mv = new Movie;
			$this->returnRequest($mv->addCollaborator($this->req['id'], $this->user, $this->req['email']));
		} else {
			$this->returnRequest([ 'e' => 2, 'list' => [ ] ]);
		}
	}
	
	/**
	 * Remove a collaborator from a movie.
	 */
	private function removeCollaborator() {
		// required fields received?
		if ($this->requiredFields(['id', 'email'])) {
			$mv = new Movie;
			$this->returnRequest($mv->removeCollaborator($this->req['id'], $this->user, $this->req['email']));
		} else {
			$this->returnRequest([ 'e' => 2, 'list' => [ ] ]);
		}
	}
	
	/**
	 * Changes a movie owner.
	 */
	private function changeOwner() {
		// required fields received?
		if ($this->requiredFields(['id', 'email'])) {
			$mv = new Movie;
			$this->returnRequest($mv->changeOwner($this->req['id'], $this->user, $this->req['email']));
		} else {
			$this->returnRequest([ 'e' => 3 ]);
		}
	}
	
	/**
	 * Getting information about the movie.
	 */
	private function infoMovie() {
		// required fields received?
		if ($this->requiredFields(['id'])) {
			$mv = new Movie;
			$this->returnRequest($mv->infoMovie($this->req['id'], $this->user));
		} else {
			$this->returnRequest([ 'e' => 2 ]);
		}
	}
	
	/**
	 * Sets plugin configuration for a movie.
	 */
	private function setPlugin() {
		// required fields received?
		if ($this->requiredFields(['id', 'plugin', 'active', 'conf'])) {
			$mv = new Movie;
			$this->returnRequest($mv->setPlugin($this->req['id'], $this->user, $this->req['plugin'], $this->req['active'], $this->req['conf']));
		} else {
			$this->returnRequest([ 'e' => 2 ]);
		}
	}
	
	/**
	 * Gets a movie list to set index.
	 */
	private function getMovieSetList() {
		$mv = new Movie;
		$this->returnRequest([
			'e' => 0,
			'list' => $mv->getMovieSetList($this->user), 
			'current' => $mv->getCurrentIndex(), 
		]);
	}

	/**
	 * Gets a list of connected showtime instances.
	 */
	private function getShowtimeList() {
		$list = [ ];
		$ck = $this->queryAll('SELECT `st_name`, MAX(st_when) AS `ultimo_show` FROM `' . $this->data->conf['databasePrefix'] . 'showtime` GROUP BY `st_name` ORDER BY `ultimo_show` DESC');
		foreach ($ck as $v) $list[] = $v['st_name'];
		$this->returnRequest([
			'e' => 0,
			'list' => $list, 
		]);
	}

	/**
	 * Gets information about a showtime instance.
	 */
	private function getShowtimeInst() {
		if ($this->requiredFields(['name'])) {
			$last = [ ];
			$movies = [ ];
			$type = '';
			$config = [ ];
			$ck = $this->queryAll('SELECT * FROM `' . $this->data->conf['databasePrefix'] . 'showtime` WHERE `st_name`=:nm ORDER BY `st_when` DESC LIMIT 1', [
				':nm' => $this->req['name'],
			]);
			if (count($ck) > 0) {
				$type = $ck[0]['st_type'];
				if ($ck[0]['st_movies'] != '') $movies = explode(',', $ck[0]['st_movies']);
				$config = json_decode($ck[0]['st_config'], true);
				if (json_last_error() != JSON_ERROR_NONE) $config = [ ];
			}
			$ck = $this->queryAll('SELECT st_when FROM `' . $this->data->conf['databasePrefix'] . 'showtime` WHERE `st_name`=:nm ORDER BY `st_when` DESC LIMIT 250', [
				':nm' => $this->req['name'],
			]);
			foreach ($ck as $v) {
				$last[] = $v['st_when'];
			}
			$ck = $this->queryAll('SELECT `mv_id`, `mv_title` FROM `' . $this->data->conf['databasePrefix'] . 'movies` ORDER BY `mv_title` ASC');
			$available = [ ];
			foreach ($ck as $v) $available[] = [
				'id' => $v['mv_id'], 
				'title' => $v['mv_title'], 
			];
			$this->returnRequest([
				'e' => 0,
				'last' => $last, 
				'type' => $type, 
				'movies' => $movies, 
				'config' => $config, 
				'available' => $available, 
			]);
		}
	}

	/**
	 * Sets a showtime application configuration.
	 */
	private function setShowtimeConf() {
		if ($this->requiredFields(['name', 'movie', 'accesskey', 'identifier', 'autoStart', 'hideCursor', 'serialPort', 'serialBaud'])) {
			$this->execute('DELETE FROM `' . $this->data->conf['databasePrefix'] . 'showtimeevt` WHERE `se_name`=:nm AND `se_type`=:tp', [
				':nm'  => $this->req['name'], 
				':tp'  => 'config', 
			]);
			$this->execute('INSERT INTO `' . $this->data->conf['databasePrefix'] . 'showtimeevt` (`se_name`, `se_type`, `se_data`) VALUES (:nm, :tp, :dt)', [
				':nm'  => $this->req['name'], 
				':tp'  => 'config', 
				':dt' => json_encode([
					'movie' => $this->req['movie'], 
					'accesskey' => $this->req['accesskey'], 
					'identifier' => $this->req['identifier'], 
					'autoStart' => $this->req['autoStart'], 
					'hideCursor' => $this->req['hideCursor'], 
					'serialPort' => $this->req['serialPort'], 
					'serialBaud' => $this->req['serialBaud']
				]), 
			]);
			$this->returnRequest(['e' => 0]);
		}
	}

	/**
	 * Sets a movie removal on a showtime application.
	 */
	private function setShowtimeRemove() {
		if ($this->requiredFields(['name', 'movie'])) {
			$this->execute('INSERT INTO `' . $this->data->conf['databasePrefix'] . 'showtimeevt` (`se_name`, `se_type`, `se_data`) VALUES (:nm, :tp, :dt)', [
				':nm'  => $this->req['name'], 
				':tp'  => 'remove', 
				':dt' => $this->req['movie'], 
			]);
			$this->returnRequest(['e' => 0]);
		}
	}

	/**
	 * Sets a movie upload to a showtime application.
	 */
	private function setShowtimeUpload() {
		if ($this->requiredFields(['name', 'movie'])) {
			$mv = new Movie;
            $exp = $mv->export($this->user, $this->req['movie'], true);
			if ($exp === false) {
				$this->returnRequest(['e' => 1]);
			} else {
				$this->execute('INSERT INTO `' . $this->data->conf['databasePrefix'] . 'showtimeevt` (`se_name`, `se_type`, `se_data`) VALUES (:nm, :tp, :dt)', [
					':nm'  => $this->req['name'], 
					':tp'  => 'upload', 
					':dt' => $this->req['movie'], 
				]);
				$this->returnRequest(['e' => 0]);
			}
		}
	}
	
	/**
	 * Sets the index movie.
	 */
	private function setIndexMovie() {
		// required fields received?
		if ($this->requiredFields(['movie'])) {
			$mv = new Movie;
			$this->returnRequest([ 'e' => $mv->setIndexMovie($this->user, $this->req['movie']) ]);
		}
	}
	
	/**
	 * Sets the render mode.
	 */
	private function setRender() {
		// required fields received?
		if ($this->requiredFields(['rd'])) {
			$mv = new Movie;
			$this->returnRequest([ 'e' => $mv->setRender($this->user, $this->req['rd']) ]);
		}
	}
	
	/**
	 * Sets the share mode.
	 */
	private function setShare() {
		// required fields received?
		if ($this->requiredFields(['sh'])) {
			$mv = new Movie;
			$this->returnRequest([ 'e' => $mv->setShare($this->user, $this->req['sh']) ]);
		}
	}
	
	/**
	 * Sets the player FPS handling mode.
	 */
	private function setFPS() {
		// required fields received?
		if ($this->requiredFields(['fps'])) {
			$mv = new Movie;
			$this->returnRequest([ 'e' => $mv->setFPS($this->user, $this->req['fps']) ]);
		}
	}

	/**
	 * Sets the Showtime configuration.
	 */
	private function setShowtime() {
		// required fields received?
		if ($this->requiredFields(['stType'])) {
			switch ($this->req['stType']) {
				case 'accesskey':
					if (isset($this->req['accesskey'])) {
						$this->setConfig('stAKey', $this->req['accesskey']);
						$this->returnRequest([ 'e' => 0 ]);
					} else {
						$this->returnRequest([ 'e' => 1 ]);
					}
					break;
			}
		}
	}
    
    /**
	 * Exports a movie.
	 */
	private function export() {
		// required fields received?
		if ($this->requiredFields(['movie'])) {
			$mv = new Movie;
            $exp = $mv->export($this->user, $this->req['movie']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}
    
    /**
	 * Checks a movie ID for importing.
	 */
	private function importId() {
		// required fields received?
		if ($this->requiredFields(['movie'])) {
            $movie = $this->cleanString($this->req['movie']);
			$mv = new Movie;
            if ($mv->importId($this->user, $movie)) {
                $this->returnRequest([ 'e' => 0, 'imp' => $movie ]);
            } else {
                $this->returnRequest([ 'e' => 1, 'imp' => '' ]);
            }
		}
	}
    
    /**
	 * Checks an uploaded zip file for movie import.
	 */
	private function importZip() {
		// required fields received?
		if ($this->requiredFields(['movie'])) {
			$mv = new Movie;
            $this->returnRequest([ 'e' => $mv->importZip($this->user, $this->req['movie']) ]);
		}
	}
    
    /**
	 * Exports a movie as a website.
	 */
	private function exportSite() {
		// required fields received?
		if ($this->requiredFields(['movie', 'mode', 'sitemap', 'location'])) {
			$mv = new Movie;
            $exp = $mv->exportSite($this->user, $this->req['movie'], $this->req['mode'], $this->req['sitemap'], $this->req['location']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}
    
    /**
	 * Exports a movie for iframe embed.
	 */
	private function exportIframe() {
		// required fields received?
		if ($this->requiredFields(['movie', 'location'])) {
			$mv = new Movie;
            $exp = $mv->exportSite($this->user, $this->req['movie'], 'webgl', '', $this->req['location'], true);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}
    
    /**
	 * Exports a movie as a PWA application.
	 */
	private function exportPwa() {
		// required fields received?
		if ($this->requiredFields(['movie', 'name', 'shortname', 'lang', 'url', 'location'])) {
			$mv = new Movie;
            $exp = $mv->exportPwa($this->user, $this->req['movie'], $this->req['name'], $this->req['shortname'], $this->req['lang'], $this->req['url'], $this->req['location']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}

	/**
	 * Exports a movie as a Showtime for Makers project.
	 */
	private function exportMakers() {
		// required fields received?
		if ($this->requiredFields(['movie', 'ip', 'platform'])) {
			$mv = new Movie;
            $exp = $mv->exportMakers($this->user, $this->req['movie'], $this->req['ip'], $this->req['platform']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}

	/**
	 * Exports a movie as SCORM or cmi5 package for LMS.
	 */
	private function exportElearn() {
		// required fields received?
		if ($this->requiredFields(['movie', 'platform'])) {
			$mv = new Movie;
            $exp = $mv->exportElearn($this->user, $this->req['movie'], $this->req['platform']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}
    
    /**
	 * Exports a movie for publishing services.
	 */
	private function exportPub() {
		// required fields received?
		if ($this->requiredFields(['movie'])) {
			$mv = new Movie;
            $exp = $mv->exportPub($this->user, $this->req['movie']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}
    
    /**
	 * Exports a movie as a desktop application.
	 */
	private function exportDesk() {
		// required fields received?
		if ($this->requiredFields(['movie', 'mode', 'window', 'width', 'height', 'favicon', 'author', 'description', 'title'])) {
			$mv = new Movie;
            $exp = $mv->exportDesk($this->user, $this->req['movie'], $this->req['mode'], $this->req['window'], $this->req['width'], $this->req['height'], $this->req['favicon'], $this->req['author'], $this->req['description'], $this->req['title']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}
    
    /**
	 * Exports a movie as a Capacitor project.
	 */
	private function exportCordova() {
		// required fields received?
		if ($this->requiredFields(['movie', 'mode', 'appid', 'fullscr', 'icon'])) {
			$mv = new Movie;
            $exp = $mv->exportCordova($this->user, $this->req['movie'], $this->req['mode'], $this->req['appid'], $this->req['fullscr'], $this->req['icon']);
            if ($exp === false) {
                $this->returnRequest([ 'e' => 1, 'exp' => '' ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'exp' => $exp ]);
            }
		}
	}
    
    /**
	 * Removes a movie.
	 */
	private function remove() {
		// required fields received?
		if ($this->requiredFields(['id'])) {
			$mv = new Movie;
            $list = $mv->remove($this->user, $this->req['id']);
            $this->returnRequest([ 'e' => 0, 'list' => $list ]);
		} else {
			$this->returnRequest([ 'e' => 2, 'list' => [ ] ]);
		}
	}
    
    /**
	 * Gets information for action blocks.
	 */
	private function acInfo() {
		// required fields received?
		if ($this->requiredFields(['id'])) {
			$mv = new Movie;
            $this->returnRequest([
                'e' => 0,
                'movies' => $mv->listAcMovies($this->user), 
                'scenes' => $mv->listAcScenes($this->req['id'])
            ]);
		} else {
			$this->returnRequest([ 'e' => 1 ]);
		}
	}
    
    /**
	 * Creates a navigation sequence.
	 */
	private function navigation() {
		// required fields received?
		if ($this->requiredFields(['movie', 'seq', 'con', 'axis'])) {
			$mv = new Movie;
            $mv->createNavigation($this->req['movie'], $this->req['seq'], $this->req['con'], $this->req['axis']);
            $this->returnRequest([ 'e' => 0 ]);
		} else {
			$this->returnRequest([ 'e' => 1 ]);
		}
	}
    
    /**
	 * Recovers the design notes.
	 */
	private function notes() {
		// required fields received?
		if ($this->requiredFields(['movie', 'scene'])) {
			$mv = new Movie;
            $notes = $mv->getNotes($this->user, $this->req['movie'], $this->req['scene']);
            if ($notes === false) {
                $this->returnRequest([ 'e' => 2 ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'notes' => $notes ]);
            }
		} else {
			$this->returnRequest([ 'e' => 1 ]);
		}
	}
    
    /**
	 * Saves a design note.
	 */
	private function saveNote() {
		// required fields received?
		if ($this->requiredFields(['movie', 'scene', 'type', 'text'])) {
			$mv = new Movie;
            $notes = $mv->saveNote($this->user, $this->req['movie'], $this->req['scene'], $this->req['type'], $this->req['text']);
            if ($notes === false) {
                $this->returnRequest([ 'e' => 2 ]);
            } else {
                $this->returnRequest([ 'e' => 0, 'notes' => $notes ]);
            }
		} else {
			$this->returnRequest([ 'e' => 1 ]);
		}
	}
    
    /**
	 * Unlocks all scenes.
	 */
	private function unlock() {
		// required fields received?
		if ($this->requiredFields(['id'])) {
			$mv = new Movie;
            if ($mv->unlockScenes($this->user, $this->req['id'])) {
                $this->returnRequest([ 'e' => 0 ]);
            } else {
                $this->returnRequest([ 'e' => 2 ]);
            }
		} else {
			$this->returnRequest([ 'e' => 1 ]);
		}
	}
    
    /**
	 * Saves the movie contraption settings.
	 */
	private function saveContraptions() {
		// required fields received?
		if ($this->requiredFields(['movie', 'data'])) {
			$mv = new Movie;
            $this->returnRequest([ 'e' => $mv->saveContraptions($this->user, $this->req['movie'], $this->req['data']) ]);
		}
	}
    
    /**
	 * Saves the movie narrative settings.
	 */
	private function saveNarrative() {
		// required fields received?
		if ($this->requiredFields(['movie', 'data'])) {
			$mv = new Movie;
			$error = $mv->saveNarrative($this->user, $this->req['movie'], $this->req['data']);
            $this->returnRequest([ 'e' => $error, 'ids' => $mv->info ]);
		}
	}

	/**
	 * Saves the movie e-learning settings.
	 */
	private function saveElearning() {
		// required fields received?
		if ($this->requiredFields(['movie', 'data'])) {
			$mv = new Movie;
			$error = $mv->saveElearning($this->user, $this->req['movie'], $this->req['data']);
            $this->returnRequest([ 'e' => $error ]);
		}
	}

	/**
	 * Lists move e-learning settings.
	 */
	private function getElearning() {
		if ($this->requiredFields(['movie'])) {
			$mv = new Movie;
			$list = $mv->getElearning($this->user, $this->req['movie']);
			$this->returnRequest([ 'e' => 0, 'list' => $list ]);
		} else {
			// error loading list
			$this->returnRequest([ 'e' => 1 ]);
		}
	}
    
    /**
	 * Re-publishes all movie files.
	 */
	private function republish() {
		// required fields received?
		if ($this->requiredFields(['movie', 'newest'])) {
			$mv = new Movie;
            $this->returnRequest([ 'e' => $mv->republish($this->user, $this->req['movie'], $this->req['newest']) ]);
		}
	}

	/**
	 * List available dynamic snippets.
	 */
	private function listSnippets() {
		// required fields received?
		if ($this->requiredFields(['movie'])) {
			$mv = new Movie;
			$list = $mv->listSnippets($this->user, $this->req['movie']);
			if ($list === false) {
				$this->returnRequest([ 'e' => 1, 'list' => [ ] ]);
			} else {
				$this->returnRequest([ 'e' => 0, 'list' => $list ]);
			}
            
		}
	}

	/**
	 * Save a dynamic snippts group.
	 */
	private function saveSnippets() {
		// required fields received?
		if ($this->requiredFields(['movie', 'name', 'code'])) {
			$mv = new Movie;
			$list = $mv->saveSnippets($this->user, $this->req['movie'], $this->req['name'], $this->req['code']);
			if ($list === false) {
				$this->returnRequest([ 'e' => 1, 'list' => [ ] ]);
			} else {
				$this->returnRequest([ 'e' => 0, 'list' => $list ]);
			}
		}
	}

	/**
	 * Load a dynamic snippts group.
	 */
	private function loadSnippets() {
		// required fields received?
		if ($this->requiredFields(['movie', 'name'])) {
			$mv = new Movie;
			$code = $mv->loadSnippets($this->user, $this->req['movie'], $this->req['name']);
			if ($code === false) {
				$this->returnRequest([ 'e' => 1, 'code' => '' ]);
			} else {
				$this->returnRequest([ 'e' => 0, 'code' => $code ]);
			}
		}
	}

	/**
	 * Remove a dynamic snippets group.
	 */
	private function removeSnippets() {
		// required fields received?
		if ($this->requiredFields(['movie', 'name'])) {
			$mv = new Movie;
			$list = $mv->removeSnippets($this->user, $this->req['movie'], $this->req['name']);
			if ($list === false) {
				$this->returnRequest([ 'e' => 1, 'list' => [ ] ]);
			} else {
				$this->returnRequest([ 'e' => 0, 'list' => $list ]);
			}
		}
	}
}