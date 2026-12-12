# Backup playout

A second Éter computer can keep a copy of the main playout's database and follow what is on air. It can take over if
the main computer stops responding, then hand the programme back when the main playout is available again.

## Before you start

- Make the same audio files available to both computers through a shared folder.
- Make sure the backup computer can reach the main playout over the station network.
- Create a remote-editing user on the main computer with the **backup playout** right, or use the main remote-editing
  password. See [Remote playlist editing](remote-editing.md) for network setup.

## Start the backup

On the second computer, choose **File → Restart as backup playout**, or start Éter with `--backup`. On Windows,
`Eter-tartalek.cmd` starts backup mode.

Enter the main playout's address and the credentials. If the shared audio folder has different paths on the two
computers, provide the path as seen by the main playout and by the backup.

## Takeover and hand-back

By default, the backup takes over after the main playout has stopped responding for 10 seconds, but only if something
was playing on the main playout at that moment. If nothing was on air there, the backup does not take over by itself.
The takeover behavior can be configured to require **Take over now** instead. When the main playout is available again, use **Hand back to
the main playout** to return playback at the corresponding point.

A normal shutdown of the main computer does not trigger a takeover. Both computers must be able to access the audio
files.

**Important:** if the network link between the two computers fails while both computers remain running, both may go
on air. Backup playout is intended for a main computer that has crashed or lost power; it does not prevent two
independently running computers from broadcasting at once.
